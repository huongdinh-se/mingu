<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Uploader;
use DOMDocument;
use DOMXPath;
use finfo;

/**
 * Safely imports an image or video from a remote HTTP/HTTPS URL into local storage.
 * - Strict SSRF protection (scheme/port allowlist, DNS resolution, private/loopback/metadata IP blocking,
 *   IP pinning via CURLOPT_RESOLVE, manual redirect handling with per-hop re-validation).
 * - Streaming download directly to a temporary file with hard byte-size limit (avoids loading into RAM).
 * - Extracts direct media URLs from accessible HTML pages (og:video, og:image, video/source, twitter:image).
 * - Validates actual file MIME type and binary signatures; never trusts remote file extensions.
 * - Stores files under public/uploads/{subDir}/ using random filenames, reusing Uploader type definitions.
 */
final class MediaImportService
{
    private const MAX_REDIRECTS = 3;
    private const MAX_HTML_BYTES = 524288; // 512 KB cap for webpage inspection
    private const CONNECT_TIMEOUT = 5;
    private const TRANSFER_TIMEOUT = 15;
    private const ALLOWED_PORTS = [80, 443];

    private const MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'video/mp4'  => 'mp4',
        'video/webm' => 'webm',
    ];

    /**
     * Unified handler for forms accepting EITHER a local file upload OR a remote image/video URL.
     * Rejects simultaneous selection to prevent silent overwrites or duplicate files.
     *
     * @param array<string, mixed>|null $fileEntry $_FILES entry
     * @return array{ok: bool, file_url?: string|null, file_type?: string|null, source_type?: string|null, error?: string}
     */
    public function resolveMediaInput(
        ?array $fileEntry,
        string $remoteUrl,
        string $subDir,
        bool $allowVideo = false,
        ?int $maxBytes = null
    ): array {
        $hasFile = is_array($fileEntry)
            && (int) ($fileEntry['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $cleanUrl = trim($remoteUrl);
        $hasUrl = $cleanUrl !== '';

        if ($hasFile && $hasUrl) {
            return [
                'ok'    => false,
                'error' => 'Vui lòng chỉ chọn tệp từ thiết bị hoặc nhập URL ảnh/video, không sử dụng đồng thời cả hai.',
            ];
        }

        if ($hasFile) {
            $limitBytes = $maxBytes ?? (int) app_config('upload.max_bytes', 5242880);
            $ext = strtolower(pathinfo((string) ($fileEntry['name'] ?? ''), PATHINFO_EXTENSION));
            $isVideo = $allowVideo && in_array($ext, array_keys(Uploader::VIDEO_TYPES), true);
            try {
                $url = Uploader::store(
                    $fileEntry,
                    $subDir,
                    $isVideo ? Uploader::VIDEO_TYPES : Uploader::IMAGE_TYPES,
                    $limitBytes
                );
                return [
                    'ok'          => true,
                    'file_url'    => $url,
                    'file_type'   => $isVideo ? 'VIDEO' : 'IMAGE',
                    'source_type' => 'upload',
                ];
            } catch (\RuntimeException $e) {
                return ['ok' => false, 'error' => $e->getMessage()];
            }
        }

        if ($hasUrl) {
            return $this->import($cleanUrl, $subDir, $maxBytes, $allowVideo);
        }

        return ['ok' => true, 'file_url' => null, 'file_type' => null, 'source_type' => null];
    }

    /**
     * @param string $url Remote HTTP/HTTPS URL (direct media file or webpage containing media)
     * @param string $subDir Target subdirectory under public/uploads/
     * @param int|null $maxBytes Maximum allowed file size in bytes (defaults to upload.max_bytes config)
     * @param bool $allowVideo Allow video MIME types (mp4/webm)
     * @return array{ok: bool, file_url?: string, file_type?: string, mime_type?: string, size?: int, source_type?: string, error?: string}
     */
    public function import(string $url, string $subDir = 'community', ?int $maxBytes = null, bool $allowVideo = true): array
    {
        if (!extension_loaded('curl')) {
            return ['ok' => false, 'error' => 'Máy chủ chưa bật tiện ích mở rộng cURL để tải tệp từ URL.'];
        }

        $cleanUrl = trim($url);
        if ($cleanUrl === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập URL ảnh hoặc video.'];
        }
        if (strlen($cleanUrl) > 2048) {
            return ['ok' => false, 'error' => 'URL quá dài (tối đa 2048 ký tự).'];
        }

        $limitBytes = $maxBytes ?? (int) app_config('upload.max_bytes', 5242880);
        if ($limitBytes <= 0) {
            $limitBytes = 5242880;
        }

        $allowedMimes = array_values(array_unique(array_values(Uploader::IMAGE_TYPES)));
        if ($allowVideo) {
            $allowedMimes = array_merge($allowedMimes, array_values(array_unique(array_values(Uploader::VIDEO_TYPES))));
        }

        $dl = $this->downloadWithRedirects($cleanUrl, $limitBytes, true);
        if (!$dl['ok']) {
            return ['ok' => false, 'error' => $dl['error']];
        }

        $tmpFile = $dl['tmp_file'];
        $finalUrl = $dl['final_url'];
        $contentType = strtolower(trim(explode(';', $dl['content_type'])[0] ?? ''));
        $sourceType = 'direct';

        try {
            $detectedMime = $this->detectMime($tmpFile);

            // If target is an accessible HTML page, try extracting media URLs from metadata/tags
            if ($detectedMime === 'text/html' || $contentType === 'text/html') {
                $html = @file_get_contents($tmpFile, false, null, 0, self::MAX_HTML_BYTES);
                $this->unlinkSafe($tmpFile);
                $tmpFile = '';

                if (!is_string($html) || trim($html) === '') {
                    return ['ok' => false, 'error' => 'Trang web không trả về nội dung để trích xuất ảnh/video.'];
                }

                $candidates = $this->extractMediaCandidates($html, $finalUrl, $allowVideo);
                if (empty($candidates)) {
                    return ['ok' => false, 'error' => 'Không tìm thấy ảnh hoặc video có thể truy cập trực tiếp trong URL trang web này.'];
                }

                $lastErr = 'Không thể tải nội dung ảnh/video từ trang web này.';
                $found = false;
                foreach (array_slice($candidates, 0, 3) as $candidateUrl) {
                    $subDl = $this->downloadWithRedirects($candidateUrl, $limitBytes, false);
                    if (!$subDl['ok']) {
                        $lastErr = $subDl['error'];
                        continue;
                    }
                    $subMime = $this->detectMime($subDl['tmp_file']);
                    if (in_array($subMime, $allowedMimes, true) && $this->verifyMediaSignature($subDl['tmp_file'], $subMime)) {
                        $tmpFile = $subDl['tmp_file'];
                        $detectedMime = $subMime;
                        $sourceType = 'extracted';
                        $found = true;
                        break;
                    }
                    $this->unlinkSafe($subDl['tmp_file']);
                    $lastErr = 'Nội dung trích xuất từ trang web không phải ảnh/video hợp lệ.';
                }

                if (!$found) {
                    return ['ok' => false, 'error' => $lastErr];
                }
            }

            if (!in_array($detectedMime, $allowedMimes, true)) {
                return ['ok' => false, 'error' => 'Định dạng nội dung từ URL không được hỗ trợ (chỉ chấp nhận JPG, PNG, WebP' . ($allowVideo ? ', MP4, WebM' : '') . ').'];
            }

            $size = (int) (@filesize($tmpFile) ?: 0);
            if ($size <= 0 || $size > $limitBytes) {
                return ['ok' => false, 'error' => 'Dung lượng tệp vượt quá giới hạn ' . $this->formatLimit($limitBytes) . '.'];
            }

            if (!$this->verifyMediaSignature($tmpFile, $detectedMime)) {
                return ['ok' => false, 'error' => 'Nội dung tệp tải về không hợp lệ hoặc bị hỏng.'];
            }

            $ext = self::MIME_TO_EXT[$detectedMime] ?? '';
            if ($ext === '') {
                return ['ok' => false, 'error' => 'Không xác định được phần mở rộng an toàn cho tệp.'];
            }

            $safeSub = preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir) ?: 'misc';
            $targetDir = APP_ROOT . '/public/uploads/' . $safeSub;
            if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
                return ['ok' => false, 'error' => 'Không thể tạo thư mục lưu trữ nội bộ.'];
            }

            $filename = bin2hex(random_bytes(16)) . '.' . $ext;
            $destPath = $targetDir . '/' . $filename;

            if (!@rename($tmpFile, $destPath)) {
                if (!@copy($tmpFile, $destPath)) {
                    return ['ok' => false, 'error' => 'Không thể lưu tệp vào kho lưu trữ nội bộ.'];
                }
                $this->unlinkSafe($tmpFile);
            }
            $tmpFile = '';

            $fileType = str_starts_with($detectedMime, 'video/') ? 'VIDEO' : 'IMAGE';

            return [
                'ok'          => true,
                'file_url'    => '/uploads/' . $safeSub . '/' . $filename,
                'file_type'   => $fileType,
                'mime_type'   => $detectedMime,
                'size'        => $size,
                'source_type' => $sourceType,
            ];
        } finally {
            if ($tmpFile !== '') {
                $this->unlinkSafe($tmpFile);
            }
        }
    }

    /**
     * Validate a URL and resolve its destination IP(s), blocking private/loopback/metadata addresses.
     *
     * @return array{ok: bool, url?: string, host?: string, port?: int, ip?: string, error?: string}
     */
    public function validateAndResolveUrl(string $url): array
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return ['ok' => false, 'error' => 'URL không hợp lệ.'];
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return ['ok' => false, 'error' => 'Không thể phân tích URL.'];
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return ['ok' => false, 'error' => 'Chỉ hỗ trợ giao thức HTTP và HTTPS.'];
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return ['ok' => false, 'error' => 'Không chấp nhận URL chứa thông tin đăng nhập.'];
        }

        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if ($host === '') {
            return ['ok' => false, 'error' => 'URL thiếu tên miền hợp lệ.'];
        }

        $defaultPort = $scheme === 'https' ? 443 : 80;
        $port = isset($parts['port']) ? (int) $parts['port'] : $defaultPort;
        if (!in_array($port, self::ALLOWED_PORTS, true)) {
            return ['ok' => false, 'error' => 'Chỉ hỗ trợ cổng kết nối tiêu chuẩn (80/443).'];
        }

        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return ['ok' => false, 'error' => 'Địa chỉ đích bị chặn vì lý do bảo mật.'];
        }

        // Direct IP literal
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (!$this->isPublicIp($host)) {
                return ['ok' => false, 'error' => 'Không được phép truy cập địa chỉ IP nội bộ hoặc không an toàn.'];
            }
            return ['ok' => true, 'url' => $url, 'host' => $host, 'port' => $port, 'ip' => $host];
        }

        // Resolve domain IPs and block if ANY resolved IP is non-public
        $ips = [];
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $rec) {
                $ip = (string) ($rec['ip'] ?? $rec['ipv6'] ?? '');
                if ($ip !== '') {
                    $ips[] = $ip;
                }
            }
        }
        if (empty($ips)) {
            $ipv4List = @gethostbynamel($host);
            if (is_array($ipv4List)) {
                $ips = $ipv4List;
            }
        }

        if (empty($ips)) {
            return ['ok' => false, 'error' => 'Không thể phân giải tên miền của URL đã nhập.'];
        }

        $pinnedIp = '';
        foreach ($ips as $ip) {
            if (!$this->isPublicIp($ip)) {
                return ['ok' => false, 'error' => 'Tên miền trỏ đến địa chỉ IP nội bộ hoặc bị chặn.'];
            }
            if ($pinnedIp === '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
                $pinnedIp = $ip;
            }
        }
        if ($pinnedIp === '') {
            $pinnedIp = $ips[0];
        }

        return ['ok' => true, 'url' => $url, 'host' => $host, 'port' => $port, 'ip' => $pinnedIp];
    }

    /**
     * Download URL via streaming cURL with manual redirect handling and SSRF re-validation on every hop.
     *
     * @return array{ok: bool, tmp_file?: string, final_url?: string, content_type?: string, error?: string}
     */
    private function downloadWithRedirects(string $initialUrl, int $maxBytes, bool $allowHtml): array
    {
        $currentUrl = $initialUrl;

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $check = $this->validateAndResolveUrl($currentUrl);
            if (!$check['ok']) {
                return ['ok' => false, 'error' => (string) $check['error']];
            }

            $tmpFile = tempnam(sys_get_temp_dir(), 'mingu_imp_');
            if ($tmpFile === false) {
                return ['ok' => false, 'error' => 'Không thể tạo tệp tạm để tải dữ liệu.'];
            }

            $fp = @fopen($tmpFile, 'wb');
            if ($fp === false) {
                $this->unlinkSafe($tmpFile);
                return ['ok' => false, 'error' => 'Không thể mở tệp tạm để ghi dữ liệu.'];
            }

            $written = 0;
            $sizeExceeded = false;
            $contentType = '';
            $location = '';
            $contentLength = -1;
            $effectiveCap = $maxBytes;

            $resolveEntry = sprintf(
                '%s:%d:%s',
                $check['host'],
                $check['port'],
                str_contains((string) $check['ip'], ':') ? '[' . $check['ip'] . ']' : $check['ip']
            );

            $ch = curl_init($currentUrl);
            if ($ch === false) {
                fclose($fp);
                $this->unlinkSafe($tmpFile);
                return ['ok' => false, 'error' => 'Không thể khởi tạo kết nối tải tệp.'];
            }

            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false, // Manual redirect loop re-validates every hop
                CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
                CURLOPT_TIMEOUT        => self::TRANSFER_TIMEOUT,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_RESOLVE        => [$resolveEntry],
                CURLOPT_USERAGENT      => 'MinguMediaImporter/1.0',
                CURLOPT_HTTPHEADER     => ['Accept: image/*,video/*,text/html;q=0.8,*/*;q=0.1'],
                CURLOPT_HEADERFUNCTION => static function ($curl, string $headerLine) use (&$contentType, &$location, &$contentLength, &$effectiveCap, $allowHtml, $maxBytes): int {
                    $len = strlen($headerLine);
                    $colon = strpos($headerLine, ':');
                    if ($colon === false) {
                        return $len;
                    }
                    $name = strtolower(trim(substr($headerLine, 0, $colon)));
                    $value = trim(substr($headerLine, $colon + 1));

                    if ($name === 'content-type') {
                        $contentType = $value;
                        $baseMime = strtolower(trim(explode(';', $value)[0] ?? ''));
                        if ($allowHtml && $baseMime === 'text/html') {
                            $effectiveCap = min($maxBytes, self::MAX_HTML_BYTES);
                        }
                    } elseif ($name === 'location') {
                        $location = $value;
                    } elseif ($name === 'content-length' && is_numeric($value)) {
                        $contentLength = (int) $value;
                        if ($contentLength > $maxBytes) {
                            return 0; // Abort oversized payload early
                        }
                    }
                    return $len;
                },
                CURLOPT_WRITEFUNCTION => static function ($curl, string $chunk) use ($fp, &$written, &$sizeExceeded, &$effectiveCap): int {
                    $chunkLen = strlen($chunk);
                    if ($written + $chunkLen > $effectiveCap) {
                        $sizeExceeded = true;
                        return 0;
                    }
                    $bytes = fwrite($fp, $chunk);
                    if ($bytes === false || $bytes !== $chunkLen) {
                        return 0;
                    }
                    $written += $bytes;
                    return $chunkLen;
                },
            ]);

            curl_exec($ch);
            $errno = curl_errno($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            fclose($fp);

            // Handle redirects manually
            if (in_array($httpCode, [301, 302, 303, 307, 308], true)) {
                $this->unlinkSafe($tmpFile);
                if ($location === '') {
                    return ['ok' => false, 'error' => 'Máy chủ chuyển hướng nhưng không cung cấp địa chỉ đích.'];
                }
                if ($hop >= self::MAX_REDIRECTS) {
                    return ['ok' => false, 'error' => 'URL chuyển hướng quá nhiều lần (tối đa ' . self::MAX_REDIRECTS . ' lần).'];
                }
                $nextUrl = $this->resolveRelativeUrl($location, $currentUrl);
                if ($nextUrl === '') {
                    return ['ok' => false, 'error' => 'Địa chỉ chuyển hướng không hợp lệ.'];
                }
                $currentUrl = $nextUrl;
                continue;
            }

            if ($sizeExceeded || ($contentLength > $maxBytes)) {
                $this->unlinkSafe($tmpFile);
                return ['ok' => false, 'error' => 'Dung lượng tệp vượt quá giới hạn ' . $this->formatLimit($maxBytes) . '.'];
            }

            if ($errno !== 0) {
                $this->unlinkSafe($tmpFile);
                return [
                    'ok'    => false,
                    'error' => $errno === CURLE_OPERATION_TIMEDOUT
                        ? 'Kết nối tải tệp bị quá thời gian chờ.'
                        : 'Không thể tải dữ liệu từ URL đã cung cấp.',
                ];
            }

            if ($httpCode < 200 || $httpCode >= 300) {
                $this->unlinkSafe($tmpFile);
                return ['ok' => false, 'error' => "Nguồn trả về mã HTTP {$httpCode}, không thể tải tệp."];
            }

            if ($written <= 0) {
                $this->unlinkSafe($tmpFile);
                return ['ok' => false, 'error' => 'URL không trả về dữ liệu.'];
            }

            return [
                'ok'           => true,
                'tmp_file'     => $tmpFile,
                'final_url'    => $currentUrl,
                'content_type' => $contentType,
            ];
        }

        return ['ok' => false, 'error' => 'URL chuyển hướng quá nhiều lần.'];
    }

    /**
     * Extract direct media candidate URLs from an accessible HTML page.
     *
     * @return string[]
     */
    private function extractMediaCandidates(string $html, string $baseUrl, bool $allowVideo): array
    {
        $prevUseErrors = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $loaded = @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (!$loaded) {
            return [];
        }

        $xpath = new DOMXPath($dom);
        $queries = [];

        if ($allowVideo) {
            $queries[] = '//meta[@property="og:video:secure_url"]/@content';
            $queries[] = '//meta[@property="og:video:url"]/@content';
            $queries[] = '//meta[@property="og:video"]/@content';
            $queries[] = '//video/source/@src';
            $queries[] = '//video/@src';
        }
        $queries[] = '//meta[@property="og:image:secure_url"]/@content';
        $queries[] = '//meta[@property="og:image"]/@content';
        $queries[] = '//meta[@name="twitter:image"]/@content';
        $queries[] = '//img/@src';

        $candidates = [];
        $seen = [];
        foreach ($queries as $q) {
            $nodes = $xpath->query($q);
            if ($nodes === false) {
                continue;
            }
            foreach ($nodes as $node) {
                $raw = trim((string) $node->nodeValue);
                if ($raw === '' || str_starts_with(strtolower($raw), 'data:')) {
                    continue;
                }
                $resolved = $this->resolveRelativeUrl($raw, $baseUrl);
                if ($resolved === '' || isset($seen[$resolved])) {
                    continue;
                }
                $seen[$resolved] = true;
                $candidates[] = $resolved;
                if (count($candidates) >= 10) {
                    return $candidates;
                }
            }
        }

        return $candidates;
    }

    private function resolveRelativeUrl(string $target, string $base): string
    {
        $target = trim($target);
        if ($target === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $target) === 1) {
            return $target;
        }
        $baseParts = parse_url($base);
        if (!is_array($baseParts) || empty($baseParts['scheme']) || empty($baseParts['host'])) {
            return '';
        }
        $scheme = strtolower((string) $baseParts['scheme']);
        $host = (string) $baseParts['host'];
        $port = isset($baseParts['port']) ? ':' . $baseParts['port'] : '';

        if (str_starts_with($target, '//')) {
            return $scheme . ':' . $target;
        }
        if (str_starts_with($target, '/')) {
            return $scheme . '://' . $host . $port . $target;
        }

        $basePath = (string) ($baseParts['path'] ?? '/');
        $dir = substr($basePath, 0, (int) strrpos($basePath, '/') + 1);
        return $scheme . '://' . $host . $port . ($dir !== '' ? $dir : '/') . $target;
    }

    private function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        // Explicitly block CGNAT 100.64.0.0/10 and IPv4-mapped IPv6
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $long = ip2long($ip);
            if ($long === false) {
                return false;
            }
            $u = sprintf('%u', $long);
            $val = (float) $u;
            if ($val >= (float) sprintf('%u', ip2long('100.64.0.0')) && $val <= (float) sprintf('%u', ip2long('100.127.255.255'))) {
                return false;
            }
            if ($val >= (float) sprintf('%u', ip2long('169.254.0.0')) && $val <= (float) sprintf('%u', ip2long('169.254.255.255'))) {
                return false;
            }
        } elseif (stripos($ip, '::ffff:') === 0) {
            $mapped = substr($ip, 7);
            return filter_var($mapped, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && $this->isPublicIp($mapped);
        }

        return true;
    }

    private function detectMime(string $filePath): string
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        return strtolower(trim((string) ($finfo->file($filePath) ?: '')));
    }

    private function verifyMediaSignature(string $filePath, string $mime): bool
    {
        if (str_starts_with($mime, 'image/')) {
            $info = @getimagesize($filePath);
            return is_array($info) && ($info[0] ?? 0) > 0 && ($info[1] ?? 0) > 0;
        }

        $fp = @fopen($filePath, 'rb');
        if ($fp === false) {
            return false;
        }
        $header = (string) fread($fp, 16);
        fclose($fp);

        if ($mime === 'video/mp4') {
            return strlen($header) >= 8 && substr($header, 4, 4) === 'ftyp';
        }
        if ($mime === 'video/webm') {
            return strlen($header) >= 4 && substr($header, 0, 4) === "\x1a\x45\xdf\xa3";
        }

        return false;
    }

    private function formatLimit(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    private function unlinkSafe(string $path): void
    {
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
    }
}

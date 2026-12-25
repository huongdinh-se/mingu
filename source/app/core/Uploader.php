<?php
declare(strict_types=1);

namespace App\Core;

use finfo;
use RuntimeException;

/**
 * Safe file uploader with extension + MIME verification, size limit, and random filenames.
 */
final class Uploader
{
    public const IMAGE_TYPES = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];

    public const DOC_TYPES = [
        'pdf'  => 'application/pdf',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
    ];

    public const VIDEO_TYPES = [
        'mp4'  => 'video/mp4',
        'webm' => 'video/webm',
    ];

    /**
     * @param array<string, mixed> $file $_FILES entry
     * @param array<string, string> $allowedMap extension => mime
     */
    public static function store(array $file, string $subDir, array $allowedMap, int $maxBytes): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException(match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Tệp tải lên vượt quá dung lượng cho phép.',
                UPLOAD_ERR_NO_FILE => 'Vui lòng chọn tệp tải lên.',
                default => 'Không thể tải tệp lên. Vui lòng thử lại.',
            });
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $origName = (string) ($file['name'] ?? '');
        $size = (int) ($file['size'] ?? 0);

        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new RuntimeException('Tệp tải lên không hợp lệ.');
        }

        if ($size <= 0 || $size > $maxBytes) {
            $maxMb = round($maxBytes / 1048576, 1);
            throw new RuntimeException("Dung lượng tệp phải nhỏ hơn hoặc bằng {$maxMb} MB.");
        }

        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!array_key_exists($ext, $allowedMap)) {
            throw new RuntimeException('Định dạng tệp không được hỗ trợ.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($tmpName);
        $allowedMimes = array_values(array_unique(array_values($allowedMap)));

        if (!in_array($detectedMime, $allowedMimes, true)) {
            throw new RuntimeException('Nội dung tệp không khớp với định dạng được phép.');
        }

        $safeSub = preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir) ?: 'misc';
        $targetDir = APP_ROOT . '/public/uploads/' . $safeSub;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Không thể tạo thư mục lưu tệp.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $destPath = $targetDir . '/' . $filename;

        if (!move_uploaded_file($tmpName, $destPath)) {
            throw new RuntimeException('Không thể lưu tệp tải lên.');
        }

        return '/uploads/' . $safeSub . '/' . $filename;
    }
}

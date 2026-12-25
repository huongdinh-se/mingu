<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Fail-closed file-based rate limiter with atomic flock(LOCK_EX).
 * Persisted per authenticated account_id (+ secondary IP bucket) so logging out,
 * resetting sessions, or opening new chat drawers cannot bypass limits.
 */
final class RateLimiter
{
    private string $storageDir;

    public function __construct(string $storageDir)
    {
        $this->storageDir = rtrim($storageDir, '/\\');
    }

    /**
     * Check and atomically record one request hit.
     *
     * @return array{allowed: bool, status: int, retry_after: int, reason: string, remaining_hour: int, remaining_day: int}
     */
    public function consume(
        string $bucketKey,
        int $cooldownSeconds,
        int $maxPerHour,
        int $maxPerDay,
        ?int $now = null
    ): array {
        $ts = $now ?? time();

        if (!$this->ensureDir()) {
            return $this->storageUnavailable();
        }

        $safeKey = hash('sha256', $bucketKey);
        $filePath = $this->storageDir . DIRECTORY_SEPARATOR . $safeKey . '.json';

        $fp = @fopen($filePath, 'c+');
        if ($fp === false) {
            return $this->storageUnavailable();
        }

        try {
            if (!@flock($fp, LOCK_EX)) {
                return $this->storageUnavailable();
            }

            rewind($fp);
            $raw = stream_get_contents($fp);
            if ($raw === false) {
                return $this->storageUnavailable();
            }

            $timestamps = [];
            $trimmed = trim($raw);
            if ($trimmed !== '') {
                $decoded = json_decode($trimmed, true);
                if (!is_array($decoded) || !isset($decoded['hits']) || !is_array($decoded['hits'])) {
                    // Fail-closed on corrupted rate-limit state to prevent bypass
                    return $this->storageUnavailable('Dữ liệu giới hạn lượt dùng không hợp lệ.');
                }
                foreach ($decoded['hits'] as $h) {
                    if (is_int($h) && $h > ($ts - 86400)) {
                        $timestamps[] = $h;
                    }
                }
                sort($timestamps);
            }

            // Cooldown check
            if ($cooldownSeconds > 0 && !empty($timestamps)) {
                $last = end($timestamps);
                $elapsed = $ts - $last;
                if ($elapsed < $cooldownSeconds) {
                    return [
                        'allowed'        => false,
                        'status'         => 429,
                        'retry_after'    => $cooldownSeconds - $elapsed,
                        'reason'         => 'Vui lòng chờ vài giây trước khi gửi câu hỏi tiếp theo.',
                        'remaining_hour' => max(0, $maxPerHour - $this->countSince($timestamps, $ts - 3600)),
                        'remaining_day'  => max(0, $maxPerDay - count($timestamps)),
                    ];
                }
            }

            // Hourly cap
            $hourHits = $this->filterSince($timestamps, $ts - 3600);
            if (count($hourHits) >= $maxPerHour) {
                $oldest = $hourHits[0];
                $retryAfter = max(1, ($oldest + 3600) - $ts);
                return [
                    'allowed'        => false,
                    'status'         => 429,
                    'retry_after'    => $retryAfter,
                    'reason'         => 'Bạn đã đạt giới hạn câu hỏi trong giờ này. Vui lòng thử lại sau.',
                    'remaining_hour' => 0,
                    'remaining_day'  => max(0, $maxPerDay - count($timestamps)),
                ];
            }

            // Daily cap
            if (count($timestamps) >= $maxPerDay) {
                $oldest = $timestamps[0];
                $retryAfter = max(1, ($oldest + 86400) - $ts);
                return [
                    'allowed'        => false,
                    'status'         => 429,
                    'retry_after'    => $retryAfter,
                    'reason'         => 'Bạn đã đạt giới hạn câu hỏi trong 24 giờ qua. Vui lòng thử lại sau.',
                    'remaining_hour' => max(0, $maxPerHour - count($hourHits)),
                    'remaining_day'  => 0,
                ];
            }

            // Record hit atomically
            $timestamps[] = $ts;
            $payload = json_encode(['hits' => array_values($timestamps)], JSON_THROW_ON_ERROR);

            rewind($fp);
            if (!ftruncate($fp, 0) || fwrite($fp, $payload) === false || !fflush($fp)) {
                return $this->storageUnavailable();
            }

            return [
                'allowed'        => true,
                'status'         => 200,
                'retry_after'    => 0,
                'reason'         => '',
                'remaining_hour' => max(0, $maxPerHour - (count($hourHits) + 1)),
                'remaining_day'  => max(0, $maxPerDay - count($timestamps)),
            ];
        } catch (\Throwable) {
            return $this->storageUnavailable();
        } finally {
            @flock($fp, LOCK_UN);
            @fclose($fp);
        }
    }

    private function ensureDir(): bool
    {
        if (is_dir($this->storageDir)) {
            return is_writable($this->storageDir);
        }
        if (!@mkdir($this->storageDir, 0750, true) && !is_dir($this->storageDir)) {
            return false;
        }
        return is_writable($this->storageDir);
    }

    /**
     * @param int[] $timestamps
     */
    private function countSince(array $timestamps, int $minTs): int
    {
        $c = 0;
        foreach ($timestamps as $t) {
            if ($t > $minTs) {
                $c++;
            }
        }
        return $c;
    }

    /**
     * @param int[] $timestamps
     * @return int[]
     */
    private function filterSince(array $timestamps, int $minTs): array
    {
        $out = [];
        foreach ($timestamps as $t) {
            if ($t > $minTs) {
                $out[] = $t;
            }
        }
        return $out;
    }

    /**
     * @return array{allowed: bool, status: int, retry_after: int, reason: string, remaining_hour: int, remaining_day: int}
     */
    private function storageUnavailable(string $reason = 'Trợ lý AI tạm thời không khả dụng (hệ thống giới hạn truy cập bận).'): array
    {
        return [
            'allowed'        => false,
            'status'         => 503,
            'retry_after'    => 30,
            'reason'         => $reason,
            'remaining_hour' => 0,
            'remaining_day'  => 0,
        ];
    }
}

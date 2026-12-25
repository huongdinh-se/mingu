<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Zero-dependency .env loader (PHP 8.3/8.4 & InfinityFree compatible).
 * Does not rely on putenv(), which may be disabled on shared hosts.
 * Supports optional PHP-guarded fallback file: app/config/env.local.php
 */
final class Env
{
    /** @var array<string, string> */
    private static array $values = [];
    private static bool $loaded = false;

    public static function load(string $envFilePath, ?string $phpFallbackPath = null): void
    {
        if (self::$loaded) {
            return;
        }

        if (is_file($envFilePath) && is_readable($envFilePath)) {
            $lines = file($envFilePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines !== false) {
                foreach ($lines as $rawLine) {
                    $line = trim($rawLine);
                    if ($line === '' || str_starts_with($line, '#')) {
                        continue;
                    }
                    $eqPos = strpos($line, '=');
                    if ($eqPos === false) {
                        continue;
                    }
                    $key = trim(substr($line, 0, $eqPos));
                    $val = trim(substr($line, $eqPos + 1));
                    if ($key === '') {
                        continue;
                    }

                    // Strip surrounding single or double quotes
                    $len = strlen($val);
                    if ($len >= 2) {
                        $first = $val[0];
                        $last = $val[$len - 1];
                        if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                            $val = substr($val, 1, -1);
                        }
                    }

                    self::$values[$key] = $val;
                }
            }
        }

        // Optional PHP-guarded override for shared hosting defense-in-depth
        if ($phpFallbackPath !== null && is_file($phpFallbackPath) && is_readable($phpFallbackPath)) {
            $override = require $phpFallbackPath;
            if (is_array($override)) {
                foreach ($override as $k => $v) {
                    if (is_string($k) && (is_string($v) || is_numeric($v) || is_bool($v))) {
                        self::$values[$k] = is_bool($v) ? ($v ? 'true' : 'false') : (string) $v;
                    }
                }
            }
        }

        self::$loaded = true;
    }

    public static function get(string $key, string $default = ''): string
    {
        if (array_key_exists($key, self::$values)) {
            return self::$values[$key];
        }
        if (array_key_exists($key, $_ENV) && is_scalar($_ENV[$key])) {
            return (string) $_ENV[$key];
        }
        $serverVal = $_SERVER[$key] ?? null;
        if (is_scalar($serverVal)) {
            return (string) $serverVal;
        }
        return $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        $val = self::get($key, '');
        return is_numeric($val) ? (int) $val : $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $val = strtolower(trim(self::get($key, '')));
        if ($val === '') {
            return $default;
        }
        return in_array($val, ['1', 'true', 'yes', 'on'], true);
    }

    public static function resetForTesting(): void
    {
        self::$values = [];
        self::$loaded = false;
    }
}

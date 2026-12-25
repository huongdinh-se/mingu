<?php
declare(strict_types=1);

/**
 * Global view helpers (escaping, formatting, active nav state).
 */

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('format_vnd')) {
    function format_vnd(float|int|string $amount): string
    {
        return number_format((float) $amount, 0, ',', '.') . 'đ';
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date): string
    {
        if (!$date) {
            return '—';
        }
        $ts = strtotime($date);
        return $ts !== false ? date('d/m/Y', $ts) : $date;
    }
}

if (!function_exists('format_datetime')) {
    function format_datetime(?string $dt): string
    {
        if (!$dt) {
            return '—';
        }
        $ts = strtotime($dt);
        return $ts !== false ? date('d/m/Y H:i', $ts) : $dt;
    }
}

if (!function_exists('current_path')) {
    function current_path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $trimmed = '/' . trim($path, '/');
        return $trimmed === '/' ? '/' : rtrim($trimmed, '/');
    }
}

if (!function_exists('is_active_nav')) {
    function is_active_nav(string $prefix): bool
    {
        $curr = current_path();
        if ($prefix === '/') {
            return $curr === '/';
        }
        return $curr === $prefix || str_starts_with($curr, rtrim($prefix, '/') . '/');
    }
}

if (!function_exists('app_config')) {
    /**
     * @param mixed $default
     * @return mixed
     */
    function app_config(string $dotKey, mixed $default = null): mixed
    {
        $cfg = $GLOBALS['mingu_config'] ?? [];
        $parts = explode('.', $dotKey);
        foreach ($parts as $p) {
            if (!is_array($cfg) || !array_key_exists($p, $cfg)) {
                return $default;
            }
            $cfg = $cfg[$p];
        }
        return $cfg;
    }
}

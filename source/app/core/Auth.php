<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Session bootstrap & authenticated user context helpers.
 */
final class Auth
{
    private const USER_KEY = '_mingu_user';

    public static function startSession(string $name = 'MINGUSESSID', int $lifetime = 7200): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = self::isHttps();

        session_name($name);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) max(600, $lifetime));

        session_start();
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        return false;
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            Csrf::regenerate();
        }
        $_SESSION[self::USER_KEY] = [
            'id'            => (int) $user['id'],
            'full_name'     => (string) $user['full_name'],
            'vku_email'     => (string) $user['vku_email'],
            'avatar_url'    => $user['avatar_url'] ?? null,
            'role'          => (string) $user['role'], // STUDENT | MANAGER | ADMIN
            'managed_field' => $user['managed_field'] ?? null,
            'class_name'    => $user['class_name'] ?? null,
            'study_status'  => $user['study_status'] ?? null,
        ];
        unset($_SESSION['ai_context']);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?: 'Lax',
            ]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function check(): bool
    {
        return isset($_SESSION[self::USER_KEY]) && is_array($_SESSION[self::USER_KEY]) && !empty($_SESSION[self::USER_KEY]['id']);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        return self::check() ? $_SESSION[self::USER_KEY] : null;
    }

    public static function id(): ?int
    {
        return self::check() ? (int) $_SESSION[self::USER_KEY]['id'] : null;
    }

    public static function role(): ?string
    {
        return self::check() ? (string) $_SESSION[self::USER_KEY]['role'] : null;
    }

    public static function managedField(): ?string
    {
        if (!self::check()) {
            return null;
        }
        $field = $_SESSION[self::USER_KEY]['managed_field'] ?? null;
        return is_string($field) && $field !== '' ? $field : null;
    }

    public static function dashboardUrlForRole(string $role): string
    {
        return match ($role) {
            'STUDENT' => '/sinh-vien/tong-quan',
            'MANAGER' => '/quan-ly/tong-quan',
            'ADMIN'   => '/quan-tri/tong-quan',
            default   => '/',
        };
    }
}

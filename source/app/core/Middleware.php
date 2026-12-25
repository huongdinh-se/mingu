<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Route-level authorization & CSRF middleware factories.
 */
final class Middleware
{
    public static function guestOnly(): callable
    {
        return static function (): bool {
            if (Auth::check()) {
                header('Location: ' . Auth::dashboardUrlForRole((string) Auth::role()));
                exit;
            }
            return true;
        };
    }

    public static function requireAuth(bool $json = false): callable
    {
        return static function () use ($json): bool {
            if (!Auth::check()) {
                if ($json) {
                    http_response_code(401);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['error' => 'Bạn cần đăng nhập để thực hiện thao tác này.'], JSON_UNESCAPED_UNICODE);
                    return false;
                }
                header('Location: /dang-nhap');
                return false;
            }
            return true;
        };
    }

    /**
     * @param string[] $allowedRoles
     */
    public static function requireRole(array $allowedRoles, bool $json = false): callable
    {
        return static function () use ($allowedRoles, $json): bool {
            if (!Auth::check()) {
                if ($json) {
                    http_response_code(401);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['error' => 'Bạn cần đăng nhập.'], JSON_UNESCAPED_UNICODE);
                    return false;
                }
                header('Location: /dang-nhap');
                return false;
            }

            if (!in_array((string) Auth::role(), $allowedRoles, true)) {
                self::renderForbidden($json);
                return false;
            }
            return true;
        };
    }

    public static function requireManagerField(string $field, bool $json = false): callable
    {
        return static function () use ($field, $json): bool {
            if (!Auth::check()) {
                if ($json) {
                    http_response_code(401);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['error' => 'Bạn cần đăng nhập.'], JSON_UNESCAPED_UNICODE);
                    return false;
                }
                header('Location: /dang-nhap');
                return false;
            }

            if (Auth::role() !== 'MANAGER' || Auth::managedField() !== $field) {
                self::renderForbidden($json);
                return false;
            }
            return true;
        };
    }

    public static function requireCsrf(bool $json = false): callable
    {
        return static function () use ($json): bool {
            if (!Csrf::verifyRequest()) {
                http_response_code(403);
                if ($json) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['error' => 'Phiên làm việc không hợp lệ (CSRF). Vui lòng tải lại trang.'], JSON_UNESCAPED_UNICODE);
                    return false;
                }
                Controller::renderStaticError(403, 'Yêu cầu không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang và thử lại.');
                return false;
            }
            return true;
        };
    }

    private static function renderForbidden(bool $json): void
    {
        http_response_code(403);
        if ($json) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Bạn không có quyền truy cập chức năng này.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        Controller::renderStaticError(403, 'Bạn không có quyền truy cập trang này.');
    }
}

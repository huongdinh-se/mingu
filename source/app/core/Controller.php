<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Base controller providing view rendering, JSON responses, redirects, and flash messages.
 */
abstract class Controller
{
    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $view, array $data = [], string $layout = 'app'): void
    {
        $viewFile = APP_ROOT . '/app/views/' . ltrim($view, '/') . '.php';
        if (!is_file($viewFile)) {
            self::renderStaticError(500, 'Không tìm thấy mẫu giao diện.');
            return;
        }

        $currentUser = Auth::user();
        $flash = self::pullFlash();
        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        $layoutFile = APP_ROOT . '/app/views/layouts/' . $layout . '.php';
        if ($layout !== '' && is_file($layoutFile)) {
            require $layoutFile;
            return;
        }

        echo $content;
    }

    /**
     * @param array<string, mixed> $payload
     */
    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }

    public static function flash(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['_mingu_flash'][] = [
                'type'    => $type, // success | danger | warning | info
                'message' => $message,
            ];
        }
    }

    /**
     * @return array<int, array{type: string, message: string}>
     */
    public static function pullFlash(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['_mingu_flash'])) {
            return [];
        }
        $items = $_SESSION['_mingu_flash'];
        unset($_SESSION['_mingu_flash']);
        return is_array($items) ? $items : [];
    }

    public static function renderStaticError(int $code, string $message = ''): void
    {
        http_response_code($code);
        $errorFile = APP_ROOT . '/app/views/errors/' . $code . '.php';
        if (!is_file($errorFile)) {
            $errorFile = APP_ROOT . '/app/views/errors/500.php';
        }
        $errorCode = $code;
        $errorMessage = $message;
        $currentUser = Auth::user();
        $pageTitle = 'Lỗi ' . $code;

        ob_start();
        if (is_file($errorFile)) {
            require $errorFile;
        } else {
            echo htmlspecialchars($code . ' - ' . $message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        $content = (string) ob_get_clean();

        $layoutFile = APP_ROOT . '/app/views/layouts/public.php';
        if (is_file($layoutFile)) {
            $flash = [];
            require $layoutFile;
        } else {
            echo $content;
        }
    }
}

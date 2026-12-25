<?php
declare(strict_types=1);

/**
 * Router script for PHP Built-in Web Server during local development.
 * Usage: php -S localhost:8000 -t public public/router.php
 */

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$filePath = __DIR__ . $uriPath;

// Deny dotfiles or sensitive extensions even in local dev
if (preg_match('#(^|/)\.#', $uriPath) || preg_match('#\.(sql|log|md|ini|env)$#i', $uriPath)) {
    http_response_code(403);
    echo '403 Forbidden';
    return true;
}

// Deny script execution inside /uploads/
if (str_starts_with($uriPath, '/uploads/') && preg_match('#\.(php|phtml|php[3-8]|phar|html|htm|js|svg)$#i', $uriPath)) {
    http_response_code(403);
    echo '403 Forbidden';
    return true;
}

// Serve static asset directly if file exists inside public/
if ($uriPath !== '/' && is_file($filePath)) {
    return false;
}

require __DIR__ . '/index.php';
return true;

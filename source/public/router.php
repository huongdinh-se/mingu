<?php
declare(strict_types=1);

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$filePath = __DIR__ . $uriPath;

if (preg_match('#(^|/)\.#', $uriPath) || preg_match('#\.(sql|log|md|ini|env)$#i', $uriPath)) {
    http_response_code(403);
    echo '403 Forbidden';
    return true;
}

if (str_starts_with($uriPath, '/uploads/') && preg_match('#\.(php|phtml|php[3-8]|phar|html|htm|js|svg)$#i', $uriPath)) {
    http_response_code(403);
    echo '403 Forbidden';
    return true;
}

if ($uriPath !== '/' && is_file($filePath)) {
    return false;
}

require __DIR__ . '/index.php';
return true;

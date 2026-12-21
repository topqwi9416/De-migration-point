<?php
/**
 * Маршрутизатор для встроенного сервера PHP (php -S ... router.php).
 * При работе под Apache/XAMPP не используется — там действует .htaccess.
 */
$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

// REST API: /api/... → api/index.php
if (preg_match('#^/api(/|$)#', $path)) {
    require __DIR__ . '/api/index.php';
    return true;
}

// Служебные файлы наружу не отдаём
// (scripts/script.js нужен страницам, поэтому из папки scripts закрыты только PHP-файлы)
if (preg_match('#(^|/)helpers(/|$)|(^|/)scripts/[^/]+\.php$|(^|/)\.|\.(sql|md|bat|sh)$|^/router\.php$#i', $path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

return false; // всё остальное (страницы, стили, картинки) отдаёт сам сервер

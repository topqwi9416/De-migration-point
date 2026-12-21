<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

date_default_timezone_set('UTC');

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
        ]);
    }
    return $pdo;
}

// Страницы: понятное сообщение вместо белого экрана. API перехватывает ошибки сам (api/index.php).
if (!defined('MP_NO_SESSION')) {
    set_exception_handler(function (Throwable $e) {
        error_log('[migration-point] ' . $e->getMessage());
        http_response_code(500);
        $hint = $e instanceof PDOException
            ? 'Не удалось работать с базой данных. Проверьте, что MySQL/MariaDB запущена, схема импортирована (database.sql) и данные подключения верны (helpers/config.local.php).'
            : 'Внутренняя ошибка сервера.';
        echo '<!DOCTYPE html><meta charset="utf-8"><title>Ошибка</title>'
           . '<body style="font-family:sans-serif;max-width:640px;margin:60px auto;line-height:1.5">'
           . '<h1>Сервис временно недоступен</h1><p>' . htmlspecialchars($hint, ENT_QUOTES, 'UTF-8') . '</p></body>';
    });
    start_staff_session(true);
}

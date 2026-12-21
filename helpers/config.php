<?php
/**
 * Настройки подключения к MySQL / MariaDB.
 * Порядок: helpers/config.local.php (создаёт мастер запуска) → переменные окружения MP_DB_* → значения по умолчанию.
 * Для XAMPP значения по умолчанию (root без пароля) подходят без изменений.
 */
$__local = __DIR__ . '/config.local.php';
if (is_file($__local)) {
    require $__local;
}
unset($__local);

defined('DB_HOST')    || define('DB_HOST', getenv('MP_DB_HOST') ?: '127.0.0.1');
defined('DB_PORT')    || define('DB_PORT', (int)(getenv('MP_DB_PORT') ?: 3306));
defined('DB_NAME')    || define('DB_NAME', getenv('MP_DB_NAME') ?: 'migration_point');
defined('DB_USER')    || define('DB_USER', getenv('MP_DB_USER') ?: 'root');
defined('DB_PASS')    || define('DB_PASS', getenv('MP_DB_PASS') !== false ? getenv('MP_DB_PASS') : '');
defined('DB_CHARSET') || define('DB_CHARSET', 'utf8mb4');

// Часовой пояс для отображения дат на страницах (в БД и API всё хранится в UTC)
defined('APP_TZ') || define('APP_TZ', 'Europe/Moscow');

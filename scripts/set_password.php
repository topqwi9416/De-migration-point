<?php
/**
 * Смена пароля сотрудника:
 *   php scripts/set_password.php admin
 *   php scripts/set_password.php inspector НовыйПароль123
 * Пароль не короче 8 символов. После смены демо-подсказка на странице входа исчезает.
 */
if (PHP_SAPI !== 'cli') {
    exit("Запускайте из командной строки.\n");
}
define('MP_NO_SESSION', true);
require_once __DIR__ . '/../helpers/db.php';

$login = $argv[1] ?? '';
if ($login === '') {
    fwrite(STDERR, "Использование: php scripts/set_password.php <логин> [новый_пароль]\n");
    exit(1);
}
$password = $argv[2] ?? '';
if ($password === '') {
    echo "Новый пароль для {$login} (не короче 8 символов): ";
    $password = rtrim((string)fgets(STDIN), "\r\n");
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Пароль слишком короткий (нужно минимум 8 символов).\n");
    exit(1);
}

try {
    $st = getDB()->prepare('UPDATE admin_users SET password_hash = :h WHERE username = :u');
    $st->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':u' => $login]);
    $exists = $st->rowCount() > 0;
    if (!$exists) {
        $chk = getDB()->prepare('SELECT COUNT(*) FROM admin_users WHERE username = :u');
        $chk->execute([':u' => $login]);
        $exists = (int)$chk->fetchColumn() > 0; // пароль мог совпасть с прежним
    }
} catch (PDOException $e) {
    fwrite(STDERR, "Ошибка базы данных: " . $e->getMessage() . "\n");
    exit(1);
}
if (!$exists) {
    fwrite(STDERR, "Сотрудник «{$login}» не найден.\n");
    exit(1);
}
echo "Пароль для «{$login}» обновлён.\n";

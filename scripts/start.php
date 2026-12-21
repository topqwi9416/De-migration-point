<?php
/**
 * Мастер запуска: проверяет PHP и MySQL/MariaDB, создаёт базу, импортирует схему и запускает сайт.
 *
 *   php scripts/start.php [--host=0.0.0.0] [--port=8000] [--reconfigure] [--reset-db]
 *
 *   --reconfigure  заново спросить параметры подключения к MySQL
 *   --reset-db     пересоздать таблицы из database.sql (все данные будут потеряны)
 */
if (PHP_SAPI !== 'cli') {
    exit("Запускайте из командной строки: php scripts/start.php\n");
}
if (PHP_VERSION_ID < 70400) {
    fwrite(STDERR, "[ОШИБКА] Нужен PHP 7.4 или новее, сейчас " . PHP_VERSION . "\n");
    exit(1);
}

$root = dirname(__DIR__);
chdir($root);
$isWindows = stripos(PHP_OS, 'WIN') === 0;
$opts = getopt('', ['host::', 'port::', 'reconfigure', 'reset-db']);
$webHost = isset($opts['host']) && $opts['host'] !== false ? $opts['host'] : '0.0.0.0';
$webPort = isset($opts['port']) && $opts['port'] !== false ? (int)$opts['port'] : 8000;

function step(string $n, string $text): void
{
    echo "\n[$n] $text\n";
}

function fail(string $text, int $code = 1): void
{
    fwrite(STDERR, "\n[ОШИБКА] $text\n");
    exit($code);
}

function prompt(string $label, string $default = '', bool $secret = false): string
{
    global $isWindows;
    echo $label . ($default !== '' ? " [$default]" : '') . ': ';
    $hide = $secret && !$isWindows && function_exists('shell_exec') && trim((string)@shell_exec('command -v stty')) !== '';
    if ($hide) {
        shell_exec('stty -echo 2>/dev/null');
    }
    $line = fgets(STDIN);
    if ($hide) {
        shell_exec('stty echo 2>/dev/null');
        echo "\n";
    }
    if ($line === false) {
        fail('Не удалось прочитать ввод. Настройте подключение к базе в helpers/config.local.php (см. README.md).');
    }
    $line = rtrim($line, "\r\n");
    return $line === '' ? $default : $line;
}

function connect_db(array $c, bool $withDb): PDO
{
    $dsn = 'mysql:host=' . $c['host'] . ';port=' . $c['port'] . ($withDb ? ';dbname=' . $c['name'] : '') . ';charset=utf8mb4';
    return new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
}

echo "=== Миграционный пункт № 770 — мастер запуска ===\n";
echo "Папка проекта: $root\n";

// 1. Расширения PHP
step('1/4', 'Проверяю PHP ' . PHP_VERSION . ' ...');
if (!extension_loaded('pdo_mysql')) {
    fail("Не включено расширение pdo_mysql.\n"
       . "  Ubuntu:  sudo apt install php-mysql\n"
       . "  РЕД ОС:  sudo dnf install php-mysqlnd   (название пакета зависит от версии, поищите: dnf search php | grep mysql)\n"
       . "  Windows: используйте PHP из XAMPP либо раскомментируйте extension=pdo_mysql в php.ini");
}

// 2. Подключение к MySQL / MariaDB
step('2/4', 'Проверяю MySQL / MariaDB ...');
$localConfig = $root . '/helpers/config.local.php';
if (isset($opts['reconfigure']) && is_file($localConfig)) {
    unlink($localConfig);
}
require $root . '/helpers/config.php';
$cfg = ['host' => DB_HOST, 'port' => DB_PORT, 'name' => DB_NAME, 'user' => DB_USER, 'pass' => DB_PASS];
$prompted = false;
$pdo = null;
for ($attempt = 1; $attempt <= 3; $attempt++) {
    try {
        $pdo = connect_db($cfg, false);
        break;
    } catch (PDOException $e) {
        echo "  Не удалось подключиться ({$cfg['user']}@{$cfg['host']}:{$cfg['port']}): " . $e->getMessage() . "\n";
        if ($attempt === 3) {
            fail("Проверьте, что MySQL/MariaDB запущена (Windows/XAMPP: кнопка Start у MySQL; Linux: sudo systemctl start mariadb), "
               . "и что пользователь и пароль верны. Подробнее — в README.md.");
        }
        echo "  Введите параметры подключения (Enter — оставить значение в скобках):\n";
        $cfg['host'] = prompt('  Адрес сервера MySQL', $cfg['host']);
        $cfg['port'] = (int)prompt('  Порт', (string)$cfg['port']);
        $cfg['user'] = prompt('  Пользователь', $cfg['user']);
        $cfg['pass'] = prompt('  Пароль', '', true);
        $cfg['name'] = prompt('  Имя базы данных', $cfg['name']);
        $prompted = true;
    }
}
if (!preg_match('/^[A-Za-z0-9_]+$/', $cfg['name'])) {
    fail('Имя базы данных может содержать только латинские буквы, цифры и подчёркивание.');
}

// 3. База и схема
step('3/4', "Готовлю базу данных {$cfg['name']} ...");
try {
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $cfg['name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
} catch (PDOException $e) {
    echo "  (создать базу автоматически не удалось: " . $e->getMessage() . " — пробую подключиться к существующей)\n";
}
try {
    $pdo = connect_db($cfg, true);
} catch (PDOException $e) {
    fail("Базы {$cfg['name']} нет, а прав на её создание у пользователя {$cfg['user']} нет.\n"
       . "Создайте её вручную (см. README.md) и запустите мастер снова.\n" . $e->getMessage());
}

$needImport = isset($opts['reset-db']);
if ($needImport) {
    $answer = prompt('  --reset-db удалит все данные портала. Продолжить? (yes/no)', 'no');
    if (strtolower($answer) !== 'yes') {
        fail('Отменено пользователем.', 0);
    }
} else {
    $needImport = $pdo->query("SHOW TABLES LIKE 'applications'")->fetchColumn() === false;
}

if ($needImport) {
    echo "  Импортирую схему и демо-данные из database.sql ...\n";
    $sql = file_get_contents($root . '/database.sql');
    if ($sql === false) {
        fail('Не найден файл database.sql');
    }
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (preg_split('/;\s*\n/', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
    echo "  Готово: таблицы созданы, демо-данные загружены.\n";
} else {
    echo "  Таблицы уже есть — импорт пропущен (данные не тронуты).\n";
}

// Сохраняем параметры, только если их вводили вручную
if ($prompted) {
    $code = "<?php\n// Создано мастером запуска. Удалите файл или запустите мастер с --reconfigure, чтобы настроить заново.\n";
    foreach (['host' => 'DB_HOST', 'port' => 'DB_PORT', 'name' => 'DB_NAME', 'user' => 'DB_USER', 'pass' => 'DB_PASS'] as $k => $const) {
        $code .= "define('$const', " . var_export($k === 'port' ? (int)$cfg[$k] : $cfg[$k], true) . ");\n";
    }
    if (file_put_contents($localConfig, $code) === false) {
        echo "  (не удалось сохранить helpers/config.local.php — проверьте права на запись)\n";
    } else {
        echo "  Параметры подключения сохранены в helpers/config.local.php\n";
    }
}

// 4. Запуск встроенного сервера PHP
step('4/4', 'Запускаю сайт ...');
$free = null;
for ($p = $webPort; $p < $webPort + 20; $p++) {
    $probe = @stream_socket_server("tcp://127.0.0.1:$p", $errno, $errstr);
    if ($probe) {
        fclose($probe);
        $free = $p;
        break;
    }
}
if ($free === null) {
    fail("Порты {$webPort}–" . ($webPort + 19) . " заняты. Укажите другой: php scripts/start.php --port=9000");
}
if ($free !== $webPort) {
    echo "  Порт $webPort занят — использую $free.\n";
}

echo "\n============================================================\n";
echo " Сайт:    http://localhost:$free/\n";
echo " Админка: http://localhost:$free/pages/login.php\n";
echo " Вход:    admin / admin123   или   inspector / migration2026\n";
echo " Проверка API: http://localhost:$free/api/health\n";
echo " Остановить сервер: Ctrl+C в этом окне\n";
echo "============================================================\n\n";

if (!$isWindows) {
    putenv('PHP_CLI_SERVER_WORKERS=4'); // несколько обработчиков, чтобы страница не «зависала» на параллельных запросах
}
$proc = proc_open(
    [PHP_BINARY, '-S', "$webHost:$free", '-t', $root, $root . '/router.php'],
    [0 => STDIN, 1 => STDOUT, 2 => STDERR],
    $pipes
);
if (!is_resource($proc)) {
    fail('Не удалось запустить встроенный сервер PHP.');
}
exit(proc_close($proc));

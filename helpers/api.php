<?php
/** Вспомогательные функции REST API: JSON-ответы, тело запроса, проверка прав. */

function json_out($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

function json_error(string $message, int $status): void
{
    json_out(['error' => $message], $status);
}

function method_not_allowed(array $allowed): void
{
    header('Allow: ' . implode(', ', $allowed));
    json_error('Метод не поддерживается', 405);
}

/** Тело запроса как JSON-объект (ассоциативный массив) или null, если тело некорректно */
function read_json_object(): ?array
{
    $data = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($data)) {
        return null;
    }
    if ($data && array_keys($data) === range(0, count($data) - 1)) {
        return null; // JSON-массив, а не объект
    }
    return $data;
}

/** Сегменты пути после /api/: /api/applications/5 → ['applications', '5'] */
function api_segments(): array
{
    $path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    $pos = strpos($path, '/api/');
    $rest = $pos === false ? '' : substr($path, $pos + 5);
    $rest = preg_replace('#^index\.php/?#', '', $rest);
    return array_values(array_filter(explode('/', trim($rest, '/')), 'strlen'));
}

function parse_id(?string $raw): ?int
{
    if ($raw === null || !ctype_digit($raw)) {
        return null;
    }
    $v = (int)$raw;
    return ($v > 0 && $v <= 2147483647) ? $v : null;
}

/** Защита от запросов с чужих сайтов: изменения принимаем только с того же origin (или не из браузера) */
function staff_write_allowed(): bool
{
    $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
    if ($site !== '') {
        return $site === 'same-origin' || $site === 'none';
    }
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') {
        return true; // curl, скрипты и т. п.
    }
    $host = (string)parse_url($origin, PHP_URL_HOST);
    $port = parse_url($origin, PHP_URL_PORT);
    $originHost = $host . ($port ? ':' . $port : '');
    $own = $_SERVER['HTTP_HOST'] ?? '';
    if (strcasecmp($originHost, $own) === 0) {
        return true;
    }
    // Хост без порта для стандартных портов
    return strcasecmp($host, preg_replace('/:\d+$/', '', $own)) === 0 && !$port;
}

function require_same_origin(): void
{
    if (!staff_write_allowed()) {
        json_error('Запрос отклонен: допустимы только запросы с этого же сайта', 403);
    }
}

function require_staff_api(): array
{
    $staff = current_staff();
    if (!$staff) {
        json_error('Требуется авторизация сотрудника', 401);
    }
    return $staff;
}

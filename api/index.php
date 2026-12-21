<?php
/**
 * REST API миграционного пункта. Единая точка входа: /api/<ресурс>[/<id>]
 * Подробности — в API.md.
 */
define('MP_NO_SESSION', true);
require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/repo.php';
require_once __DIR__ . '/../helpers/api.php';

start_staff_session(false); // сессия только если у клиента есть cookie

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$seg    = api_segments();
$res    = $seg[0] ?? '';
$arg    = $seg[1] ?? null;

try {
    switch ($res) {
        case '':
            json_out(['name' => 'Миграционный пункт № 770 — API', 'docs' => 'API.md']);

        case 'health':
            getDB()->query('SELECT 1');
            json_out(['ok' => true]);

        case 'services':
            if ($method !== 'GET') method_not_allowed(['GET']);
            json_out(['services' => array_map('service_to_api', get_services(getDB()))]);

        case 'stats':
            if ($method !== 'GET') method_not_allowed(['GET']);
            json_out(get_stats(getDB()));

        case 'auth':
            handle_auth($method, $arg);

        case 'gallery':
            handle_gallery($method, $arg);

        case 'applications':
            handle_applications($method, $arg);

        default:
            json_error('Маршрут не найден', 404);
    }
} catch (PDOException $e) {
    error_log('[migration-point api] ' . $e->getMessage());
    json_error('База данных недоступна или не настроена. Проверьте helpers/config.local.php и импорт database.sql', 503);
} catch (Throwable $e) {
    error_log('[migration-point api] ' . $e->getMessage());
    json_error('Внутренняя ошибка сервера', 500);
}

// ---------------------------------------------------------------- /api/auth/*
function handle_auth(string $method, ?string $action): void
{
    if ($action === 'login') {
        if ($method !== 'POST') method_not_allowed(['POST']);
        require_same_origin();
        $body = read_json_object();
        $username = trim((string)($body['username'] ?? ''));
        $password = (string)($body['password'] ?? '');
        if ($username === '' || $password === '') {
            json_error('Введите логин и пароль', 400);
        }
        $user = authenticate_staff(getDB(), $username, $password);
        if (!$user) {
            json_error('Неверный логин или пароль', 401);
        }
        start_staff_session(true);
        session_regenerate_id(true);
        $_SESSION['staff'] = $user;
        json_out(['user' => $user]);
    }
    if ($action === 'logout') {
        if ($method !== 'POST') method_not_allowed(['POST']);
        require_same_origin();
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }
        json_out(['ok' => true]);
    }
    if ($action === 'me') {
        if ($method !== 'GET') method_not_allowed(['GET']);
        $staff = current_staff();
        if (!$staff) {
            json_out(['authenticated' => false, 'error' => 'Требуется авторизация сотрудника'], 401);
        }
        json_out(['authenticated' => true, 'user' => $staff]);
    }
    json_error('Маршрут не найден', 404);
}

// ---------------------------------------------------------------- /api/gallery[/:id]
function handle_gallery(string $method, ?string $arg): void
{
    $db = getDB();
    if ($arg === null) {
        if ($method === 'GET') {
            // Сотрудники видят все фото (и скрытые), посетители — только активные
            json_out(['photos' => array_map('photo_to_api', get_photos($db, !is_staff()))]);
        }
        if ($method === 'POST') {
            require_same_origin();
            require_staff_api();
            $body = read_json_object();
            if ($body === null) json_error('Заполните данные изображения', 400);
            $err = validate_photo_input($body, false, $clean);
            if ($err) json_error($err, 400);
            json_out(['photo' => photo_to_api(create_photo($db, $clean))], 201);
        }
        method_not_allowed(['GET', 'POST']);
    }

    if (!in_array($method, ['PATCH', 'DELETE'], true)) method_not_allowed(['PATCH', 'DELETE']);
    require_same_origin();
    require_staff_api();
    $id = parse_id($arg);
    if (!$id) json_error('Некорректный ID', 400);

    if ($method === 'PATCH') {
        $body = read_json_object();
        if ($body === null) json_error('Не удалось прочитать данные фотографии', 400);
        $err = validate_photo_input($body, true, $clean);
        if ($err) json_error($err, 400);
        if (!get_photo($db, $id)) json_error('Фотография не найдена', 404);
        json_out(['photo' => photo_to_api(update_photo($db, $id, $clean))]);
    }
    if (!delete_photo($db, $id)) json_error('Фотография не найдена', 404);
    json_out(['ok' => true, 'id' => $id]);
}

// ---------------------------------------------------------------- /api/applications[/:id]
function handle_applications(string $method, ?string $arg): void
{
    $db = getDB();

    if ($arg === null) {
        if ($method === 'POST') {
            $body = read_json_object();
            if ($body === null) json_error('Не удалось прочитать данные заявления', 400);
            $err = validate_application_input($body, $clean);
            if ($err) json_error($err, 400);
            $app = create_application($db, $clean);
            json_out(['application' => application_to_api($app), 'trackingNumber' => $app['tracking_number']], 201);
        }
        if ($method !== 'GET') method_not_allowed(['GET', 'POST']);

        // Публичная проверка статуса по номеру
        $tracking = strtoupper(trim((string)($_GET['tracking'] ?? '')));
        if ($tracking !== '') {
            $app = find_application_by_tracking($db, $tracking);
            if (!$app) json_error("Заявление с номером {$tracking} не найдено", 404);
            json_out([
                'application' => application_to_public($app),
                'history'     => array_map('history_to_api', get_history($db, (int)$app['id'])),
            ]);
        }

        // Список для сотрудников
        require_staff_api();
        $items = list_applications($db, $_GET);
        json_out(['applications' => array_map('application_to_api', $items), 'stats' => status_counts($db)]);
    }

    // /applications/:id — только сотрудники
    if (!in_array($method, ['GET', 'PATCH', 'DELETE'], true)) method_not_allowed(['GET', 'PATCH', 'DELETE']);
    if ($method !== 'GET') require_same_origin();
    $staff = require_staff_api();
    $id = parse_id($arg);
    if (!$id) json_error('Некорректный ID', 400);

    if ($method === 'GET') {
        $app = get_application($db, $id);
        if (!$app) json_error('Заявление не найдено', 404);
        json_out(['application' => application_to_api($app), 'history' => array_map('history_to_api', get_history($db, $id))]);
    }

    if ($method === 'PATCH') {
        $body = read_json_object();
        if ($body === null) json_error('Не удалось прочитать изменения заявления', 400);
        $status = null;
        if (array_key_exists('status', $body)) {
            if (!is_string($body['status']) || !in_array($body['status'], APPLICATION_STATUSES, true)) {
                json_error('Недопустимый статус заявления', 400);
            }
            $status = $body['status'];
        }
        $comment = false;
        if (array_key_exists('adminComment', $body)) {
            if ($body['adminComment'] !== null && !is_string($body['adminComment'])) {
                json_error('Комментарий должен быть текстом', 400);
            }
            $comment = $body['adminComment'];
        }
        $app = update_application($db, $id, $status, $comment, $staff['fullName']);
        if (!$app) json_error('Заявление не найдено', 404);
        json_out(['application' => application_to_api($app), 'history' => array_map('history_to_api', get_history($db, $id))]);
    }

    if (!delete_application($db, $id)) json_error('Заявление не найдено', 404);
    json_out(['ok' => true, 'id' => $id]);
}

<?php
/**
 * Работа с данными: услуги, заявления, история, фотоальбом, сотрудники.
 * Эти функции используют и страницы (pages/), и REST API (api/), чтобы логика была одна.
 * Функции валидации возвращают строку с ошибкой или null.
 */

// ---------- Преобразование строк БД в формат API (camelCase, даты в ISO 8601 UTC) ----------
function iso_utc(?string $dt): ?string
{
    if (!$dt) {
        return null;
    }
    $d = new DateTime($dt, new DateTimeZone('UTC'));
    return $d->format('Y-m-d\TH:i:s.000\Z');
}

function json_assoc(?string $json): array
{
    $v = $json ? json_decode($json, true) : null;
    return is_array($v) ? $v : [];
}

function service_to_api(array $r): array
{
    return [
        'id'             => (int)$r['id'],
        'slug'           => $r['slug'],
        'title'          => $r['title'],
        'shortTitle'     => $r['short_title'],
        'description'    => $r['description'],
        'processingDays' => (int)$r['processing_days'],
        'stateFee'       => $r['state_fee'],
        'requiredDocs'   => array_values(json_assoc($r['required_docs'])),
        'sortOrder'      => (int)$r['sort_order'],
    ];
}

function application_to_api(array $r): array
{
    return [
        'id'                 => (int)$r['id'],
        'trackingNumber'     => $r['tracking_number'],
        'serviceType'        => $r['service_type'],
        'status'             => $r['status'],
        'applicantFullName'  => $r['applicant_full_name'],
        'applicantBirthDate' => $r['applicant_birth_date'],
        'applicantPhone'     => $r['applicant_phone'],
        'applicantEmail'     => $r['applicant_email'],
        'currentPassport'    => $r['current_passport'],
        'address'            => $r['address'],
        'details'            => (object)json_assoc($r['details']),
        'adminComment'       => $r['admin_comment'],
        'createdAt'          => iso_utc($r['created_at']),
        'updatedAt'          => iso_utc($r['updated_at']),
    ];
}

/** Публичная карточка статуса (без телефона, паспорта и адреса) */
function application_to_public(array $r): array
{
    return [
        'id'                => (int)$r['id'],
        'trackingNumber'    => $r['tracking_number'],
        'serviceType'       => $r['service_type'],
        'status'            => $r['status'],
        'applicantFullName' => $r['applicant_full_name'],
        'adminComment'      => $r['admin_comment'],
        'createdAt'         => iso_utc($r['created_at']),
        'updatedAt'         => iso_utc($r['updated_at']),
    ];
}

function history_to_api(array $r): array
{
    return [
        'id'            => (int)$r['id'],
        'applicationId' => (int)$r['application_id'],
        'oldStatus'     => $r['old_status'],
        'newStatus'     => $r['new_status'],
        'comment'       => $r['comment'],
        'changedBy'     => $r['changed_by'],
        'createdAt'     => iso_utc($r['created_at']),
    ];
}

function photo_to_api(array $r): array
{
    return [
        'id'        => (int)$r['id'],
        'title'     => $r['title'],
        'caption'   => $r['caption'],
        'imageUrl'  => $r['image_url'],
        'stampCode' => $r['stamp_code'],
        'sortOrder' => (int)$r['sort_order'],
        'isActive'  => (bool)$r['is_active'],
    ];
}

// ---------- Услуги и статистика ----------
function get_services(PDO $db): array
{
    return $db->query('SELECT * FROM service_types ORDER BY sort_order, id')->fetchAll();
}

function get_stats(PDO $db): array
{
    $total = (int)$db->query('SELECT COUNT(*) FROM applications')->fetchColumn();
    $done  = (int)$db->query("SELECT COUNT(*) FROM applications WHERE status IN ('approved','ready_for_pickup')")->fetchColumn();
    $svc   = (int)$db->query('SELECT COUNT(*) FROM service_types')->fetchColumn();
    return ['totalApplications' => $total, 'completedApplications' => $done, 'servicesCount' => $svc];
}

// ---------- Заявления ----------
function validate_application_input(array $in, ?array &$clean): ?string
{
    $clean = null;
    $service = trim((string)($in['serviceType'] ?? ''));
    if (!in_array($service, SERVICE_SLUGS, true)) {
        return 'Выбран некорректный тип услуги';
    }

    $name  = trim((string)($in['applicantFullName'] ?? ''));
    $birth = trim((string)($in['applicantBirthDate'] ?? ''));
    $phone = trim((string)($in['applicantPhone'] ?? ''));
    if ($name === '' || $birth === '' || $phone === '') {
        return 'Заполните обязательные поля: ФИО, дата рождения и контактный телефон';
    }

    $birthYmd = parse_date($birth);
    if ($birthYmd === null || $birthYmd > date('Y-m-d') || $birthYmd < '1900-01-01') {
        return 'Дата рождения указана неверно (формат ГГГГ-ММ-ДД)';
    }
    if (preg_match_all('/\d/', $phone) < 10) {
        return 'Укажите контактный телефон полностью';
    }

    $email    = trim((string)($in['applicantEmail'] ?? ''));
    $passport = trim((string)($in['currentPassport'] ?? ''));
    $address  = trim((string)($in['address'] ?? ''));
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Адрес электронной почты указан неверно';
    }
    if (str_len($name) > 255 || str_len($phone) > 32 || str_len($email) > 255
        || str_len($passport) > 64 || str_len($address) > 1000) {
        return 'Одно из полей слишком длинное';
    }

    // Принимаем только поля выбранной услуги
    $details = [];
    $raw = isset($in['details']) && is_array($in['details']) ? $in['details'] : [];
    foreach (SERVICE_FIELDS[$service] as $key => $_meta) {
        if (isset($raw[$key]) && is_string($raw[$key]) && trim($raw[$key]) !== '') {
            $value = trim($raw[$key]);
            if (str_len($value) > 500) {
                return 'Значение одного из дополнительных полей слишком длинное';
            }
            $details[$key] = $value;
        }
    }

    $clean = [
        'serviceType'        => $service,
        'applicantFullName'  => $name,
        'applicantBirthDate' => $birthYmd,
        'applicantPhone'     => $phone,
        'applicantEmail'     => $email !== '' ? $email : null,
        'currentPassport'    => $passport !== '' ? $passport : null,
        'address'            => $address !== '' ? $address : null,
        'details'            => $details,
    ];
    return null;
}

/** Создаёт заявление и запись в истории. Номер вида MP-2026-0007 строится из id строки (без гонок). */
function create_application(PDO $db, array $c): array
{
    $db->beginTransaction();
    try {
        $db->prepare(
            'INSERT INTO applications
               (tracking_number, service_type, status, applicant_full_name, applicant_birth_date,
                applicant_phone, applicant_email, current_passport, address, details)
             VALUES (:t, :s, \'new\', :n, :b, :p, :e, :c, :a, :d)'
        )->execute([
            ':t' => 'TMP-' . bin2hex(random_bytes(8)),
            ':s' => $c['serviceType'],
            ':n' => $c['applicantFullName'],
            ':b' => $c['applicantBirthDate'],
            ':p' => $c['applicantPhone'],
            ':e' => $c['applicantEmail'],
            ':c' => $c['currentPassport'],
            ':a' => $c['address'],
            ':d' => json_encode((object)$c['details'], JSON_UNESCAPED_UNICODE),
        ]);
        $id = (int)$db->lastInsertId();
        $tracking = sprintf('MP-%s-%04d', date('Y'), $id);
        $db->prepare('UPDATE applications SET tracking_number = :t WHERE id = :id')
           ->execute([':t' => $tracking, ':id' => $id]);
        $db->prepare(
            "INSERT INTO application_history (application_id, old_status, new_status, comment, changed_by)
             VALUES (:id, NULL, 'new', 'Заявление подано через электронный портал', 'Система')"
        )->execute([':id' => $id]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
    return get_application($db, $id);
}

function get_application(PDO $db, int $id): ?array
{
    $st = $db->prepare('SELECT * FROM applications WHERE id = :id');
    $st->execute([':id' => $id]);
    return $st->fetch() ?: null;
}

function find_application_by_tracking(PDO $db, string $tracking): ?array
{
    $st = $db->prepare('SELECT * FROM applications WHERE tracking_number = :t');
    $st->execute([':t' => $tracking]);
    return $st->fetch() ?: null;
}

function get_history(PDO $db, int $applicationId): array
{
    $st = $db->prepare('SELECT * FROM application_history WHERE application_id = :id ORDER BY created_at DESC, id DESC');
    $st->execute([':id' => $applicationId]);
    return $st->fetchAll();
}

/** Условия фильтра для списка заявлений. Возвращает [WHERE-строка, параметры] */
function application_filter(array $f): array
{
    $where = [];
    $params = [];
    $status = trim((string)($f['status'] ?? ''));
    if ($status !== '' && $status !== 'all' && in_array($status, APPLICATION_STATUSES, true)) {
        $where[] = 'status = :status';
        $params[':status'] = $status;
    }
    $service = trim((string)($f['serviceType'] ?? ''));
    if ($service !== '' && $service !== 'all' && in_array($service, SERVICE_SLUGS, true)) {
        $where[] = 'service_type = :service';
        $params[':service'] = $service;
    }
    $q = trim((string)($f['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $where[] = '(tracking_number LIKE :q1 OR applicant_full_name LIKE :q2 OR applicant_phone LIKE :q3 OR current_passport LIKE :q4)';
        foreach ([':q1', ':q2', ':q3', ':q4'] as $p) {
            $params[$p] = $like;
        }
    }
    return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
}

function count_applications(PDO $db, array $f): int
{
    [$where, $params] = application_filter($f);
    $st = $db->prepare("SELECT COUNT(*) FROM applications $where");
    $st->execute($params);
    return (int)$st->fetchColumn();
}

/** $limit = null — без ограничения (так отвечает API) */
function list_applications(PDO $db, array $f, ?int $limit = null, int $offset = 0): array
{
    [$where, $params] = application_filter($f);
    $sql = "SELECT * FROM applications $where ORDER BY created_at DESC, id DESC";
    if ($limit !== null) {
        $sql .= ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset;
    }
    $st = $db->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function status_counts(PDO $db): array
{
    $stats = ['total' => 0, 'new' => 0, 'in_review' => 0, 'approved' => 0, 'ready_for_pickup' => 0, 'rejected' => 0];
    foreach ($db->query('SELECT status, COUNT(*) AS c FROM applications GROUP BY status') as $row) {
        $stats[$row['status']] = (int)$row['c'];
        $stats['total'] += (int)$row['c'];
    }
    return $stats;
}

/**
 * Меняет статус и/или комментарий инспектора и пишет историю.
 * $status = null — не менять; $comment === false — не менять, null/'' — очистить.
 * Возвращает обновлённую строку или null, если заявления нет.
 */
function update_application(PDO $db, int $id, ?string $status, $comment, string $changedBy): ?array
{
    $db->beginTransaction();
    try {
        $st = $db->prepare('SELECT * FROM applications WHERE id = :id FOR UPDATE');
        $st->execute([':id' => $id]);
        $existing = $st->fetch();
        if (!$existing) {
            $db->rollBack();
            return null;
        }
        $nextStatus  = $status ?? $existing['status'];
        $nextComment = $comment === false
            ? $existing['admin_comment']
            : ((is_string($comment) && trim($comment) !== '') ? trim($comment) : null);

        if ($nextStatus !== $existing['status'] || $nextComment !== $existing['admin_comment']) {
            $db->prepare('UPDATE applications SET status = :s, admin_comment = :c WHERE id = :id')
               ->execute([':s' => $nextStatus, ':c' => $nextComment, ':id' => $id]);
            $text = $nextComment ?? ($nextStatus !== $existing['status']
                ? 'Статус заявления обновлен'
                : 'Обновлен комментарий инспектора');
            $db->prepare(
                'INSERT INTO application_history (application_id, old_status, new_status, comment, changed_by)
                 VALUES (:id, :o, :n, :c, :by)'
            )->execute([':id' => $id, ':o' => $existing['status'], ':n' => $nextStatus, ':c' => $text, ':by' => $changedBy]);
        }
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
    return get_application($db, $id);
}

function delete_application(PDO $db, int $id): bool
{
    $st = $db->prepare('DELETE FROM applications WHERE id = :id');
    $st->execute([':id' => $id]);
    return $st->rowCount() > 0;
}

// ---------- Фотоальбом «корочка» ----------
function get_photos(PDO $db, bool $onlyActive): array
{
    $where = $onlyActive ? 'WHERE is_active = 1' : '';
    return $db->query("SELECT * FROM gallery_photos $where ORDER BY sort_order, id")->fetchAll();
}

function get_photo(PDO $db, int $id): ?array
{
    $st = $db->prepare('SELECT * FROM gallery_photos WHERE id = :id');
    $st->execute([':id' => $id]);
    return $st->fetch() ?: null;
}

function validate_image_url(string $url): bool
{
    return str_len($url) <= 512 && preg_match('#^(https?://\S+|/?[\w\-./%]+)$#u', $url) === 1;
}

/**
 * Проверка полей фото. $in — ключи title, caption, imageUrl, stampCode, sortOrder, isActive
 * (присутствуют только те, что меняются). $partial = true — для PATCH.
 */
function validate_photo_input(array $in, bool $partial, ?array &$clean): ?string
{
    $clean = [];
    foreach (['title' => 255, 'caption' => 2000, 'imageUrl' => 512, 'stampCode' => 64] as $field => $max) {
        if (!array_key_exists($field, $in)) {
            if (!$partial && $field !== 'stampCode') {
                return 'Заполните название, подпись и URL изображения';
            }
            continue;
        }
        if (!is_string($in[$field]) || trim($in[$field]) === '') {
            return $partial ? "Поле «{$field}» должно быть непустым текстом" : 'Заполните название, подпись и URL изображения';
        }
        $v = trim($in[$field]);
        if (str_len($v) > $max) {
            return "Поле «{$field}» слишком длинное";
        }
        if ($field === 'imageUrl' && !validate_image_url($v)) {
            return 'Некорректный адрес изображения. Укажите путь вида media/photo.jpg или полный URL';
        }
        $clean[$field] = $v;
    }
    if (!$partial && !isset($clean['stampCode'])) {
        $clean['stampCode'] = 'МП-770-05';
    }
    if (array_key_exists('sortOrder', $in)) {
        $n = filter_var($in['sortOrder'], FILTER_VALIDATE_INT);
        if ($n === false || $n < 0 || $n > 100000) {
            return 'Некорректный порядок сортировки';
        }
        $clean['sortOrder'] = $n;
    }
    if (array_key_exists('isActive', $in)) {
        if (!is_bool($in['isActive'])) {
            return 'Поле активности должно быть true/false';
        }
        $clean['isActive'] = $in['isActive'];
    }
    if ($partial && !$clean) {
        return 'Нет данных для изменения';
    }
    return null;
}

function create_photo(PDO $db, array $c): array
{
    $db->prepare(
        'INSERT INTO gallery_photos (title, caption, image_url, stamp_code, sort_order, is_active)
         VALUES (:t, :c, :i, :s, :o, :a)'
    )->execute([
        ':t' => $c['title'],
        ':c' => $c['caption'],
        ':i' => $c['imageUrl'],
        ':s' => $c['stampCode'],
        ':o' => $c['sortOrder'] ?? 10,
        ':a' => array_key_exists('isActive', $c) ? (int)$c['isActive'] : 1,
    ]);
    return get_photo($db, (int)$db->lastInsertId());
}

function update_photo(PDO $db, int $id, array $c): ?array
{
    $map = ['title' => 'title', 'caption' => 'caption', 'imageUrl' => 'image_url',
            'stampCode' => 'stamp_code', 'sortOrder' => 'sort_order', 'isActive' => 'is_active'];
    $sets = [];
    $params = [':id' => $id];
    foreach ($map as $key => $col) {
        if (array_key_exists($key, $c)) {
            $sets[] = "$col = :$key";
            $params[":$key"] = is_bool($c[$key]) ? (int)$c[$key] : $c[$key];
        }
    }
    if ($sets) {
        $db->prepare('UPDATE gallery_photos SET ' . implode(', ', $sets) . ' WHERE id = :id')->execute($params);
    }
    return get_photo($db, $id);
}

function delete_photo(PDO $db, int $id): bool
{
    $st = $db->prepare('DELETE FROM gallery_photos WHERE id = :id');
    $st->execute([':id' => $id]);
    return $st->rowCount() > 0;
}

// ---------- Сотрудники ----------
function authenticate_staff(PDO $db, string $username, string $password): ?array
{
    $st = $db->prepare('SELECT * FROM admin_users WHERE username = :u');
    $st->execute([':u' => $username]);
    $user = $st->fetch();
    // password_verify выполняем и для несуществующего логина, чтобы время ответа не выдавало его наличие
    $hash = $user ? $user['password_hash'] : '$2y$10$0000000000000000000000000000000000000000000000000000.';
    if (!password_verify($password, $hash) || !$user) {
        return null;
    }
    return [
        'id'       => (int)$user['id'],
        'username' => $user['username'],
        'fullName' => $user['full_name'],
        'role'     => $user['role'],
    ];
}

/** Демо-пароли из database.sql. Подсказка на странице входа показывается, пока они не заменены. */
const DEMO_STAFF = ['admin' => 'admin123', 'inspector' => 'migration2026'];

function active_demo_accounts(PDO $db): array
{
    $found = [];
    foreach ($db->query('SELECT username, password_hash, role FROM admin_users') as $row) {
        $demo = DEMO_STAFF[$row['username']] ?? null;
        if ($demo !== null && password_verify($demo, $row['password_hash'])) {
            $found[] = ['username' => $row['username'], 'password' => $demo, 'role' => $row['role']];
        }
    }
    return $found;
}

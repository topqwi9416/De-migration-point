<?php
/**
 * Общие функции сайта: пути, экранирование, сессия сотрудника, flash-сообщения,
 * CSRF-защита, даты, пагинация.
 */
require_once __DIR__ . '/constants.php';

// ---------- Пути ----------
// BASE_URL определяется автоматически (положение проекта относительно корня сайта),
// поэтому проект можно положить в любую папку htdocs без правки ссылок.
if (!defined('BASE_URL')) {
    $mpRoot = str_replace('\\', '/', (string)realpath(dirname(__DIR__)));
    $mpDoc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($mpDoc !== '' && strpos($mpRoot, $mpDoc) === 0) {
        define('BASE_URL', rtrim(substr($mpRoot, strlen($mpDoc)), '/'));
    } else {
        $mpScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        define('BASE_URL', rtrim(dirname(dirname($mpScript)), '/\\.'));
    }
    unset($mpRoot, $mpDoc, $mpScript);
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function page_url(string $page): string
{
    return url('pages/' . ltrim($page, '/'));
}

function redirect(string $page): void
{
    header('Location: ' . page_url($page));
    exit;
}

/** Адрес картинки из БД: полный URL и «/путь» остаются как есть, «media/x.jpg» — относительно корня проекта */
function media_url(string $path): string
{
    if (preg_match('#^(https?:)?//#i', $path) || strpos($path, '/') === 0) {
        return $path;
    }
    return url($path);
}

// ---------- Вывод ----------
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function str_len(string $s): int
{
    return (int)preg_match_all('/./su', $s);
}

// ---------- Сессия сотрудника ----------
const SESSION_NAME = 'mp_admin_session';

/**
 * Страницы стартуют сессию всегда ($create = true).
 * API — только если у клиента уже есть cookie сессии (или при входе).
 */
function start_staff_session(bool $create): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if (!$create && empty($_COOKIE[SESSION_NAME])) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $https,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_staff(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }
    return $_SESSION['staff'] ?? null;
}

function is_staff(): bool
{
    return current_staff() !== null;
}

function require_staff(): array
{
    $staff = current_staff();
    if (!$staff) {
        set_flash('info', 'Войдите в систему, чтобы открыть панель инспектора.');
        redirect('login.php');
    }
    return $staff;
}

// ---------- Flash-сообщения (показываются один раз после редиректа) ----------
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flash(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return [];
    }
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Вызывать в начале обработки любого POST-запроса со страниц */
function csrf_verify(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        die('Недействительный токен формы. Вернитесь назад, обновите страницу и повторите действие.');
    }
}

// ---------- Даты ----------
/** Строка из БД (UTC) → объект DateTime в часовом поясе отображения */
function local_dt(?string $utc): ?DateTime
{
    if (!$utc) {
        return null;
    }
    $d = new DateTime($utc, new DateTimeZone('UTC'));
    $d->setTimezone(new DateTimeZone(APP_TZ));
    return $d;
}

function fmt_dt(?string $utc): string
{
    $d = local_dt($utc);
    return $d ? $d->format('d.m.Y H:i') : '—';
}

/** '2026-09-15' → '15.09.2026' */
function format_date(?string $ymd): string
{
    if (!$ymd) {
        return '—';
    }
    $d = DateTime::createFromFormat('Y-m-d', $ymd);
    return $d ? $d->format('d.m.Y') : e($ymd);
}

/** Принимает 'ГГГГ-ММ-ДД' (поле date) или 'ДД.ММ.ГГГГ'. Возвращает 'ГГГГ-ММ-ДД' или null */
function parse_date(string $input): ?string
{
    $input = trim($input);
    foreach (['Y-m-d', 'd.m.Y'] as $format) {
        $d = DateTime::createFromFormat('!' . $format, $input);
        $errors = DateTime::getLastErrors();
        if ($d && (!$errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
            return $d->format('Y-m-d');
        }
    }
    return null;
}

// ---------- Статусы и услуги ----------
function status_label(string $status): string
{
    return STATUS_META[$status]['label'] ?? $status;
}

function status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(status_label($status)) . '</span>';
}

function service_label(string $slug): string
{
    return SERVICE_LABELS[$slug] ?? $slug;
}

// ---------- Пагинация ----------
const PER_PAGE = 10;

/** Возвращает [текущая страница, всего страниц, смещение] */
function paginate(int $total, int $perPage = PER_PAGE): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
    return [$page, $pages, ($page - 1) * $perPage];
}

/** $params — остальные параметры запроса (фильтры), сохраняются в ссылках */
function render_pagination(int $page, int $pages, string $base, array $params = []): string
{
    if ($pages <= 1) {
        return '';
    }
    unset($params['page']);
    $link = function (int $n) use ($base, $params): string {
        return e($base . '?' . http_build_query($params + ['page' => $n]));
    };
    $html = '<nav class="pagination" aria-label="Страницы">';
    if ($page > 1) {
        $html .= '<a href="' . $link($page - 1) . '">&laquo;</a>';
    }
    for ($i = 1; $i <= $pages; $i++) {
        $cls = $i === $page ? ' class="active"' : '';
        $html .= '<a' . $cls . ' href="' . $link($i) . '">' . $i . '</a>';
    }
    if ($page < $pages) {
        $html .= '<a href="' . $link($page + 1) . '">&raquo;</a>';
    }
    return $html . '</nav>';
}

<?php
require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/repo.php';

$staff = require_staff();
$db    = getDB();
$id    = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$app   = $id > 0 ? get_application($db, $id) : null;

if (!$app) {
    http_response_code(404);
    set_flash('error', 'Заявление не найдено');
    redirect('admin.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'update') {
        $status = (string)($_POST['status'] ?? '');
        if (!in_array($status, APPLICATION_STATUSES, true)) {
            set_flash('error', 'Недопустимый статус заявления');
        } else {
            update_application($db, $id, $status, (string)($_POST['adminComment'] ?? ''), $staff['fullName']);
            set_flash('success', 'Заявление обновлено');
        }
        redirect('admin_view.php?id=' . $id);
    }
    if ($action === 'delete') {
        delete_application($db, $id);
        set_flash('success', 'Заявление ' . $app['tracking_number'] . ' удалено');
        redirect('admin.php');
    }
}

$history = get_history($db, $id);
$details = json_assoc($app['details']);

$pageTitle = 'Заявление ' . $app['tracking_number'];
$active    = 'admin';
ob_start();
?>
<section class="section">
    <p><a href="<?= e(page_url('admin.php')) ?>">← К списку заявлений</a></p>
    <div class="row-between">
        <h1><?= e($app['tracking_number']) ?></h1>
        <?= status_badge($app['status']) ?>
    </div>

    <div class="two-col">
        <div class="panel">
            <h3>Заявитель</h3>
            <dl class="kv">
                <dt>Услуга</dt><dd><?= e(service_label($app['service_type'])) ?></dd>
                <dt>ФИО</dt><dd><?= e($app['applicant_full_name']) ?></dd>
                <dt>Дата рождения</dt><dd><?= e(format_date($app['applicant_birth_date'])) ?></dd>
                <dt>Телефон</dt><dd><?= e($app['applicant_phone']) ?></dd>
                <dt>E-mail</dt><dd><?= e($app['applicant_email'] ?: '—') ?></dd>
                <dt>Паспорт</dt><dd><?= e($app['current_passport'] ?: '—') ?></dd>
                <dt>Адрес</dt><dd><?= e($app['address'] ?: '—') ?></dd>
                <dt>Подана</dt><dd><?= e(fmt_dt($app['created_at'])) ?></dd>
                <dt>Обновлена</dt><dd><?= e(fmt_dt($app['updated_at'])) ?></dd>
            </dl>
            <?php if ($details): ?>
                <h3>Сведения по услуге</h3>
                <dl class="kv">
                    <?php foreach ($details as $k => $v): ?>
                        <dt><?= e(detail_label((string)$k)) ?></dt><dd><?= e($v) ?></dd>
                    <?php endforeach; ?>
                </dl>
            <?php endif; ?>
        </div>

        <div>
            <div class="panel">
                <h3>Решение инспектора</h3>
                <form method="post" class="form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="action" value="update">
                    <label>Статус
                        <select name="status">
                            <?php foreach (APPLICATION_STATUSES as $s): ?>
                                <option value="<?= e($s) ?>" <?= $app['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Комментарий (виден заявителю)
                        <textarea name="adminComment" rows="4"><?= e($app['admin_comment']) ?></textarea>
                    </label>
                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </form>
                <form method="post" class="danger-zone" data-confirm="Удалить заявление <?= e($app['tracking_number']) ?> безвозвратно?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="action" value="delete">
                    <button type="submit" class="btn btn-danger btn-sm">Удалить заявление</button>
                </form>
            </div>

            <div class="panel">
                <h3>История</h3>
                <ol class="timeline">
                    <?php foreach ($history as $h): ?>
                        <li>
                            <div class="tl-top"><?= status_badge($h['new_status']) ?> <span class="muted"><?= e(fmt_dt($h['created_at'])) ?></span></div>
                            <?php if ($h['comment']): ?><div><?= e($h['comment']) ?></div><?php endif; ?>
                            <div class="muted"><?= e($h['changed_by']) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';

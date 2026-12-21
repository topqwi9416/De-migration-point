<?php
require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/repo.php';

$db       = getDB();
$tracking = strtoupper(trim((string)($_GET['tracking'] ?? '')));
$app      = null;
$history  = [];
$notFound = false;

if ($tracking !== '') {
    $app = find_application_by_tracking($db, $tracking);
    if ($app) {
        $history = get_history($db, (int)$app['id']);
    } else {
        $notFound = true;
    }
}

$pageTitle = 'Проверка статуса';
$active    = 'track';
ob_start();
?>
<section class="section narrow">
    <h1>Проверка статуса заявления</h1>
    <p class="muted">Введите номер заявления, который вы получили при подаче (например, MP-2026-0001).</p>

    <form method="get" class="inline-form">
        <input type="text" name="tracking" required placeholder="MP-2026-0001" value="<?= e($tracking) ?>" aria-label="Номер заявления">
        <button type="submit" class="btn btn-primary">Найти</button>
    </form>

    <?php if ($notFound): ?>
        <div class="alert alert-error">Заявление с номером <?= e($tracking) ?> не найдено. Проверьте номер и попробуйте снова.</div>
    <?php elseif ($app): ?>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <div class="muted">Заявление</div>
                    <h2><?= e($app['tracking_number']) ?></h2>
                </div>
                <?= status_badge($app['status']) ?>
            </div>
            <p class="status-desc"><?= e(STATUS_META[$app['status']]['description'] ?? '') ?></p>
            <dl class="kv">
                <dt>Услуга</dt><dd><?= e(service_label($app['service_type'])) ?></dd>
                <dt>Заявитель</dt><dd><?= e($app['applicant_full_name']) ?></dd>
                <dt>Подано</dt><dd><?= e(fmt_dt($app['created_at'])) ?></dd>
                <dt>Обновлено</dt><dd><?= e(fmt_dt($app['updated_at'])) ?></dd>
                <?php if ($app['admin_comment']): ?>
                    <dt>Комментарий инспектора</dt><dd><?= e($app['admin_comment']) ?></dd>
                <?php endif; ?>
            </dl>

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
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';

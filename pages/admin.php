<?php
require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/repo.php';

$staff = require_staff();
$db    = getDB();

$filters = [
    'status'      => (string)($_GET['status'] ?? ''),
    'serviceType' => (string)($_GET['serviceType'] ?? ''),
    'q'           => trim((string)($_GET['q'] ?? '')),
];
$stats = status_counts($db);
$total = count_applications($db, $filters);
[$page, $pages, $offset] = paginate($total);
$items = list_applications($db, $filters, PER_PAGE, $offset);
$keep  = array_filter($filters, function ($v) { return $v !== '' && $v !== 'all'; });

$pageTitle = 'Панель инспектора';
$active    = 'admin';
ob_start();
?>
<section class="section">
    <div class="row-between">
        <div>
            <h1>Заявления граждан</h1>
            <p class="muted"><?= e($staff['fullName']) ?> — <?= e($staff['role']) ?></p>
        </div>
        <a class="btn" href="<?= e(page_url('admin_gallery.php')) ?>">Фотоальбом «корочка»</a>
    </div>

    <div class="stat-cards">
        <a class="stat-card" href="<?= e(page_url('admin.php')) ?>"><b><?= $stats['total'] ?></b><span>Всего</span></a>
        <?php foreach (APPLICATION_STATUSES as $s): ?>
            <a class="stat-card st-<?= e($s) ?>" href="<?= e(page_url('admin.php?status=' . $s)) ?>">
                <b><?= $stats[$s] ?></b><span><?= e(status_label($s)) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <form method="get" class="filters">
        <input type="search" name="q" placeholder="Номер, ФИО, телефон, паспорт" value="<?= e($filters['q']) ?>">
        <select name="status">
            <option value="">Все статусы</option>
            <?php foreach (APPLICATION_STATUSES as $s): ?>
                <option value="<?= e($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="serviceType">
            <option value="">Все услуги</option>
            <?php foreach (SERVICE_LABELS as $slug => $label): ?>
                <option value="<?= e($slug) ?>" <?= $filters['serviceType'] === $slug ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Найти</button>
        <?php if ($keep): ?><a class="btn" href="<?= e(page_url('admin.php')) ?>">Сбросить</a><?php endif; ?>
    </form>

    <?php if (!$items): ?>
        <div class="alert alert-info">Заявлений по выбранным условиям нет.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Номер</th><th>Услуга</th><th>Заявитель</th><th>Телефон</th><th>Подана</th><th>Статус</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($items as $a): ?>
                    <tr>
                        <td><b><?= e($a['tracking_number']) ?></b></td>
                        <td><?= e(service_label($a['service_type'])) ?></td>
                        <td><?= e($a['applicant_full_name']) ?></td>
                        <td><?= e($a['applicant_phone']) ?></td>
                        <td><?= e(fmt_dt($a['created_at'])) ?></td>
                        <td><?= status_badge($a['status']) ?></td>
                        <td><a class="btn btn-sm" href="<?= e(page_url('admin_view.php?id=' . (int)$a['id'])) ?>">Открыть</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="muted">Найдено: <?= $total ?></p>
        <?= render_pagination($page, $pages, page_url('admin.php'), $keep) ?>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';

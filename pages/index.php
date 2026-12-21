<?php
require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/repo.php';

$db       = getDB();
$stats    = get_stats($db);
$services = get_services($db);
$photos   = get_photos($db, true);

$pageTitle = 'Главная';
$active    = 'home';
ob_start();
?>
<section class="hero">
    <div class="hero-text">
        <span class="chip">Государственный прием заявлений онлайн</span>
        <h1>Миграционный пункт: паспортный и регистрационный учет</h1>
        <p>Подавайте электронные заявления на замену или восстановление паспорта РФ, регистрацию несовершеннолетних детей, а также временную и постоянную регистрацию по месту пребывания и жительства. Статус заявления можно проверить по номеру.</p>
        <div class="hero-actions">
            <a class="btn btn-primary" href="<?= e(page_url('apply.php')) ?>">Подать заявление</a>
            <a class="btn" href="<?= e(page_url('track.php')) ?>">Проверить статус</a>
        </div>
        <div class="stats">
            <div><b><?= (int)$stats['servicesCount'] ?></b><span>Базовые госуслуги</span></div>
            <div><b><?= (int)$stats['totalApplications'] ?></b><span>Принято заявок</span></div>
            <div><b><?= (int)$stats['completedApplications'] ?></b><span>Одобрено / готово</span></div>
        </div>
    </div>

    <?php if ($photos): ?>
    <div class="booklet" id="booklet" data-total="<?= count($photos) ?>">
        <div class="booklet-head">
            <span>Фотоархив пункта приема</span>
            <span>Вклейка № <b class="bk-n">1</b> из <?= count($photos) ?></span>
        </div>
        <div class="booklet-pages">
            <?php foreach ($photos as $i => $p): ?>
                <figure class="booklet-page<?= $i === 0 ? ' active' : '' ?>">
                    <div class="booklet-img">
                        <img src="<?= e(media_url($p['image_url'])) ?>" alt="<?= e($p['title']) ?>" loading="<?= $i === 0 ? 'eager' : 'lazy' ?>">
                        <span class="stamp"><?= e($p['stamp_code']) ?></span>
                    </div>
                    <figcaption>
                        <h3><?= e($p['title']) ?></h3>
                        <p><?= e($p['caption']) ?></p>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
        <?php if (count($photos) > 1): ?>
        <div class="booklet-nav">
            <button type="button" class="btn bk-prev">← Назад</button>
            <button type="button" class="btn btn-primary bk-next">Листать →</button>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</section>

<section id="services" class="section">
    <h2>Услуги миграционного пункта</h2>
    <p class="muted">Основные направления подачи заявлений. Выберите услугу, чтобы перейти к заполнению формы.</p>
    <div class="cards">
        <?php foreach ($services as $s): $docs = json_assoc($s['required_docs']); ?>
            <article class="card">
                <h3><?= e($s['title']) ?></h3>
                <p><?= e($s['description']) ?></p>
                <ul class="meta">
                    <li>Срок: до <?= (int)$s['processing_days'] ?> дн.</li>
                    <li>Госпошлина: <?= e($s['state_fee']) ?></li>
                </ul>
                <details>
                    <summary>Необходимые документы</summary>
                    <ul><?php foreach ($docs as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul>
                </details>
                <a class="btn btn-primary" href="<?= e(page_url('apply.php?service=' . urlencode($s['slug']))) ?>">Оформить заявку</a>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';

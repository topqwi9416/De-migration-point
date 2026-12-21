<?php
/**
 * Общий шаблон. Страница задаёт:
 *   $pageTitle — заголовок вкладки
 *   $content   — HTML содержимого (ob_start / ob_get_clean)
 *   $active    — подсветка пункта меню: home | apply | track | admin
 */
$pageTitle = $pageTitle ?? 'Миграционный пункт № 770';
$active    = $active ?? '';
$flashes   = get_flash();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — Миграционный пункт № 770</title>
    <link rel="stylesheet" href="<?= e(url('styles/style.css')) ?>">
</head>
<body>

<header class="site-header">
    <div class="topstrip">
        <div class="wrap topstrip-inner">
            <span><i class="dot"></i> Территориальный отдел по вопросам миграции • Пункт приема № 770</span>
            <span class="topstrip-right">Горячая линия: <strong>8 (800) 222-74-47</strong> &nbsp;|&nbsp; Пн–Сб: 09:00 – 19:00</span>
        </div>
    </div>
    <div class="wrap header-inner">
        <a class="logo" href="<?= e(page_url('index.php')) ?>">
            <span class="logo-mark">★</span>
            <span>
                <b>Миграционный пункт</b>
                <small>Паспортный и регистрационный учет граждан</small>
            </span>
        </a>
        <nav class="main-nav">
            <a class="<?= $active === 'home' ? 'on' : '' ?>" href="<?= e(page_url('index.php#services')) ?>">Услуги</a>
            <a class="<?= $active === 'apply' ? 'on' : '' ?>" href="<?= e(page_url('apply.php')) ?>">Подать заявление</a>
            <a class="<?= $active === 'track' ? 'on' : '' ?>" href="<?= e(page_url('track.php')) ?>">Проверить статус</a>
            <?php if (is_staff()): ?>
                <a class="nav-btn <?= $active === 'admin' ? 'on' : '' ?>" href="<?= e(page_url('admin.php')) ?>">Панель инспектора</a>
                <form class="nav-logout" method="post" action="<?= e(page_url('logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-link">Выход</button>
                </form>
            <?php else: ?>
                <a class="nav-btn" href="<?= e(page_url('login.php')) ?>">Админка</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="wrap">
    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>

    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="wrap footer-grid">
        <div>
            <b>Миграционный пункт № 770</b>
            <p>Официальная автоматизированная система приема и учета заявлений граждан по вопросам паспортного и регистрационного учета.</p>
        </div>
        <div>
            <b>Адрес приема граждан</b>
            <p>119049, г. Москва, ул. Покровка, д. 42, строение 1, окна № 1–12</p>
        </div>
        <div>
            <b>Режим работы</b>
            <p>Пн–Пт: 09:00 – 19:00<br>Сб: 09:00 – 16:00 • Вс: выходной</p>
        </div>
        <div>
            <b>Контакты и доступ</b>
            <p>8 (800) 222-74-47<br><a href="<?= e(page_url('login.php')) ?>">Вход в панель инспектора →</a></p>
        </div>
    </div>
    <div class="copy">&copy; <?= date('Y') ?> Миграционный пункт № 770</div>
</footer>

<script src="<?= e(url('scripts/script.js')) ?>"></script>
</body>
</html>

<?php
require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/repo.php';

if (is_staff()) {
    redirect('admin.php');
}

$db    = getDB();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $user = authenticate_staff($db, trim((string)($_POST['username'] ?? '')), (string)($_POST['password'] ?? ''));
    if ($user) {
        session_regenerate_id(true);
        $_SESSION['staff'] = $user;
        set_flash('success', 'Добро пожаловать, ' . $user['fullName'] . '.');
        redirect('admin.php');
    }
    $error = 'Неверный логин или пароль';
}

$demo = active_demo_accounts($db);

$pageTitle = 'Вход для сотрудников';
$active    = 'admin';
ob_start();
?>
<section class="section narrow login-box">
    <h1>Вход в панель инспектора</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Логин
            <input type="text" name="username" required autofocus autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>">
        </label>
        <label>Пароль
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <button type="submit" class="btn btn-primary btn-lg">Войти</button>
    </form>
    <?php if ($demo): ?>
        <div class="alert alert-info demo">
            <b>Демо-доступ</b> (отключится после смены паролей):
            <ul>
                <?php foreach ($demo as $d): ?>
                    <li><code><?= e($d['username']) ?></code> / <code><?= e($d['password']) ?></code> — <?= e($d['role']) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';

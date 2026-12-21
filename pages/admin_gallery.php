<?php
require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/repo.php';

require_staff();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $input  = [
        'title'     => (string)($_POST['title'] ?? ''),
        'caption'   => (string)($_POST['caption'] ?? ''),
        'imageUrl'  => (string)($_POST['imageUrl'] ?? ''),
        'stampCode' => (string)($_POST['stampCode'] ?? ''),
        'sortOrder' => $_POST['sortOrder'] ?? '10',
        'isActive'  => !empty($_POST['isActive']),
    ];

    if ($action === 'create') {
        if (trim($input['stampCode']) === '') unset($input['stampCode']);
        $err = validate_photo_input($input, false, $clean);
        if ($err) {
            set_flash('error', $err);
        } else {
            create_photo($db, $clean);
            set_flash('success', 'Фотография добавлена');
        }
    } elseif ($action === 'update' && $id > 0 && get_photo($db, $id)) {
        $err = validate_photo_input($input, true, $clean);
        if ($err) {
            set_flash('error', $err);
        } else {
            update_photo($db, $id, $clean);
            set_flash('success', 'Фотография обновлена');
        }
    } elseif ($action === 'delete' && $id > 0) {
        delete_photo($db, $id);
        set_flash('success', 'Фотография удалена');
    }
    redirect('admin_gallery.php');
}

$photos = get_photos($db, false);

$pageTitle = 'Фотоальбом';
$active    = 'admin';
ob_start();
?>
<section class="section">
    <p><a href="<?= e(page_url('admin.php')) ?>">← К заявлениям</a></p>
    <h1>Фотографии в «корочке»</h1>
    <p class="muted">Картинки кладите в папку <code>media/</code> и указывайте путь вида <code>media/photo.jpg</code> (либо полный URL). Скрытые фото не показываются на главной.</p>

    <div class="panel">
        <h3>Добавить фотографию</h3>
        <form method="post" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="grid-2">
                <label>Название <input type="text" name="title" maxlength="255" required></label>
                <label>Путь к картинке <input type="text" name="imageUrl" maxlength="512" required placeholder="media/photo.jpg"></label>
            </div>
            <label>Подпись <textarea name="caption" rows="2" maxlength="2000" required></textarea></label>
            <div class="grid-2">
                <label>Штамп <input type="text" name="stampCode" maxlength="64" placeholder="МП-770-05"></label>
                <label>Порядок <input type="number" name="sortOrder" value="10" min="0" max="100000"></label>
            </div>
            <input type="hidden" name="isActive" value="1">
            <button type="submit" class="btn btn-primary">Добавить</button>
        </form>
    </div>

    <?php foreach ($photos as $p): ?>
        <div class="panel photo-row">
            <img src="<?= e(media_url($p['image_url'])) ?>" alt="">
            <form method="post" class="form" style="flex:1">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <input type="hidden" name="action" value="update">
                <div class="grid-2">
                    <label>Название <input type="text" name="title" maxlength="255" required value="<?= e($p['title']) ?>"></label>
                    <label>Путь к картинке <input type="text" name="imageUrl" maxlength="512" required value="<?= e($p['image_url']) ?>"></label>
                </div>
                <label>Подпись <textarea name="caption" rows="2" maxlength="2000" required><?= e($p['caption']) ?></textarea></label>
                <div class="grid-3">
                    <label>Штамп <input type="text" name="stampCode" maxlength="64" required value="<?= e($p['stamp_code']) ?>"></label>
                    <label>Порядок <input type="number" name="sortOrder" value="<?= (int)$p['sort_order'] ?>" min="0" max="100000"></label>
                    <label class="check"><input type="checkbox" name="isActive" value="1" <?= $p['is_active'] ? 'checked' : '' ?>> Показывать на сайте</label>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Сохранить</button>
            </form>
            <form method="post" data-confirm="Удалить фотографию «<?= e($p['title']) ?>»?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-danger btn-sm">Удалить</button>
            </form>
        </div>
    <?php endforeach; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';

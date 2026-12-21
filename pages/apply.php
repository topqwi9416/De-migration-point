<?php
require_once __DIR__ . '/../helpers/db.php';
require_once __DIR__ . '/../helpers/repo.php';

$db       = getDB();
$services = get_services($db);
$selected = $_POST['serviceType'] ?? ($_GET['service'] ?? SERVICE_SLUGS[0]);
if (!in_array($selected, SERVICE_SLUGS, true)) {
    $selected = SERVICE_SLUGS[0];
}
$old = [];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old = $_POST;
    $input = [
        'serviceType'        => $_POST['serviceType'] ?? '',
        'applicantFullName'  => $_POST['applicantFullName'] ?? '',
        'applicantBirthDate' => $_POST['applicantBirthDate'] ?? '',
        'applicantPhone'     => $_POST['applicantPhone'] ?? '',
        'applicantEmail'     => $_POST['applicantEmail'] ?? '',
        'currentPassport'    => $_POST['currentPassport'] ?? '',
        'address'            => $_POST['address'] ?? '',
        'details'            => is_array($_POST['details'] ?? null) ? $_POST['details'] : [],
    ];
    $error = validate_application_input($input, $clean);
    if (!$error) {
        $app = create_application($db, $clean);
        set_flash('success', 'Заявление принято. Ваш номер: ' . $app['tracking_number'] . '. Сохраните его — по нему можно проверить статус.');
        redirect('track.php?tracking=' . urlencode($app['tracking_number']));
    }
}

function old_val(array $old, string $key, string $default = ''): string
{
    return e($old[$key] ?? $default);
}

$pageTitle = 'Подать заявление';
$active    = 'apply';
ob_start();
?>
<section class="section narrow">
    <h1>Подача заявления</h1>
    <p class="muted">Поля, отмеченные <span class="req">*</span>, обязательны. Заявление будет рассмотрено инспектором миграционного пункта.</p>

    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" class="form" novalidate>
        <?= csrf_field() ?>

        <fieldset>
            <legend>Услуга</legend>
            <label>Тип услуги <span class="req">*</span>
                <select name="serviceType" id="serviceType">
                    <?php foreach ($services as $s): ?>
                        <option value="<?= e($s['slug']) ?>" <?= $s['slug'] === $selected ? 'selected' : '' ?>><?= e($s['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </fieldset>

        <fieldset>
            <legend>Сведения о заявителе</legend>
            <label>ФИО полностью <span class="req">*</span>
                <input type="text" name="applicantFullName" maxlength="255" required placeholder="Иванов Иван Иванович" value="<?= old_val($old, 'applicantFullName') ?>">
            </label>
            <div class="grid-2">
                <label>Дата рождения <span class="req">*</span>
                    <input type="date" name="applicantBirthDate" required max="<?= date('Y-m-d') ?>" value="<?= old_val($old, 'applicantBirthDate') ?>">
                </label>
                <label>Контактный телефон <span class="req">*</span>
                    <input type="tel" name="applicantPhone" data-phone-mask required placeholder="+7 (___) ___-__-__" value="<?= old_val($old, 'applicantPhone') ?>">
                </label>
            </div>
            <div class="grid-2">
                <label>Электронная почта
                    <input type="email" name="applicantEmail" maxlength="255" placeholder="name@example.ru" value="<?= old_val($old, 'applicantEmail') ?>">
                </label>
                <label>Паспорт (серия и номер)
                    <input type="text" name="currentPassport" maxlength="64" placeholder="4512 883920" value="<?= old_val($old, 'currentPassport') ?>">
                </label>
            </div>
            <label>Адрес проживания
                <input type="text" name="address" maxlength="1000" placeholder="г. Москва, ул. …, д. …, кв. …" value="<?= old_val($old, 'address') ?>">
            </label>
        </fieldset>

        <?php foreach (SERVICE_FIELDS as $slug => $fields): ?>
            <fieldset class="service-fields" data-service="<?= e($slug) ?>" <?= $slug !== $selected ? 'hidden' : '' ?>>
                <legend>Дополнительные сведения: <?= e(service_label($slug)) ?></legend>
                <?php foreach ($fields as $key => [$label, $type, $hint]): $val = $old['details'][$key] ?? ''; ?>
                    <label><?= e($label) ?>
                        <?php if ($type === 'select'): ?>
                            <select name="details[<?= e($key) ?>]">
                                <option value="">— выберите —</option>
                                <?php foreach ($hint as $opt): ?>
                                    <option value="<?= e($opt) ?>" <?= $val === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($type === 'textarea'): ?>
                            <textarea name="details[<?= e($key) ?>]" rows="3" maxlength="500" placeholder="<?= e($hint) ?>"><?= e($val) ?></textarea>
                        <?php else: ?>
                            <input type="<?= e($type) ?>" name="details[<?= e($key) ?>]" maxlength="500" placeholder="<?= e($hint) ?>" value="<?= e($val) ?>">
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>
        <?php endforeach; ?>

        <button type="submit" class="btn btn-primary btn-lg">Отправить заявление</button>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';

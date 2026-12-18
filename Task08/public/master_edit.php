<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$id = positiveInt($_GET['id'] ?? null);
if ($id === null) {
    http_response_code(404);
    renderHeader('Мастер не найден', 'masters');
    echo '<h1>Мастер не найден</h1><p><a class="btn" href="index.php">К списку мастеров</a></p>';
    renderFooter();
    exit;
}

$master = findMaster($id);
if ($master === false) {
    http_response_code(404);
    renderHeader('Мастер не найден', 'masters');
    echo '<h1>Мастер не найден</h1><p>Запись с таким номером отсутствует в базе.</p>'
        . '<p><a class="btn" href="index.php">К списку мастеров</a></p>';
    renderFooter();
    exit;
}

$errors = takeErrors();
$mode = 'edit';
$masterId = $id;
$form = [
    'last_name' => old('last_name', $master['last_name']),
    'first_name' => old('first_name', $master['first_name']),
    'middle_name' => old('middle_name', $master['middle_name'] ?? ''),
    'phone' => old('phone', $master['phone'] ?? ''),
    'gender_scope' => old('gender_scope', $master['gender_scope']),
    'hire_date' => old('hire_date', $master['hire_date']),
    'dismissal_date' => old('dismissal_date', $master['dismissal_date'] ?? ''),
];
clearOld();

if (isPost()) {
    [$data, $validationErrors] = validateMaster($_POST, $id);

    if ($validationErrors === []) {
        try {
            updateMaster($id, $data);
            flash('Данные мастера сохранены.');
            redirect('index.php');
        } catch (PDOException $exception) {
            $validationErrors['form'] = friendlyDbError($exception);
        }
    }

    keepErrors($validationErrors);
    rememberOld($_POST);
    redirect('master_edit.php?id=' . $id);
}

renderHeader('Редактировать мастера', 'masters');
?>
<p class="breadcrumbs"><a href="index.php">Мастера</a> &rarr; Редактировать: <?= h($master['full_name']) ?></p>
<h1>Редактировать мастера</h1>

<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error"><?= h($errors['form']) ?></div>
<?php endif; ?>
<?php renderErrors(array_diff_key($errors, ['form' => true])); ?>

<form class="form" method="post" action="master_edit.php?id=<?= (int) $id ?>" novalidate>
    <?php require __DIR__ . '/_master_fields.php'; ?>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Сохранить изменения</button>
        <a class="btn" href="index.php">Отмена</a>
        <a class="btn" href="schedules.php?master_id=<?= (int) $id ?>">График работы</a>
        <a class="btn" href="master_works.php?id=<?= (int) $id ?>">Выполненные работы</a>
    </div>
</form>
<?php
renderFooter();

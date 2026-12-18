<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$errors = takeErrors();
$mode = 'create';
$masterId = null;
$form = [
    'last_name' => old('last_name'),
    'first_name' => old('first_name'),
    'middle_name' => old('middle_name'),
    'phone' => old('phone'),
    'gender_scope' => old('gender_scope', 'all'),
    'hire_date' => old('hire_date', date('Y-m-d')),
    'dismissal_date' => old('dismissal_date'),
];
clearOld();

if (isPost()) {
    [$data, $validationErrors] = validateMaster($_POST);

    if ($validationErrors === []) {
        try {
            $newId = createMaster($data);
            flash('Мастер добавлен.');
            redirect('index.php');
        } catch (PDOException $exception) {
            $validationErrors['form'] = friendlyDbError($exception);
        }
    }

    keepErrors($validationErrors);
    rememberOld($_POST);
    redirect('master_create.php');
}

renderHeader('Добавить мастера', 'masters');
?>
<p class="breadcrumbs"><a href="index.php">Мастера</a> &rarr; Добавить</p>
<h1>Добавить мастера</h1>

<?php renderErrors($errors); ?>

<form class="form" method="post" action="master_create.php" novalidate>
    <?php require __DIR__ . '/_master_fields.php'; ?>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Сохранить</button>
        <a class="btn" href="index.php">Отмена</a>
    </div>
</form>
<?php
renderFooter();

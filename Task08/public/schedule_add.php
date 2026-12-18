<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$masterId = positiveInt($_GET['master_id'] ?? $_POST['master_id'] ?? null);
if ($masterId === null || ($master = findMaster($masterId)) === false) {
    http_response_code(404);
    renderHeader('Мастер не найден', 'masters');
    echo '<h1>Мастер не найден</h1><p><a class="btn" href="index.php">К списку мастеров</a></p>';
    renderFooter();
    exit;
}

$errors = takeErrors();
$day = old('day_of_week', '1');
$form = [
    'day_of_week' => $day,
    'start_time' => old('start_time', '09:00'),
    'end_time' => old('end_time', '18:00'),
    'is_working' => old('is_working', '1'),
];
clearOld();

if (isPost()) {
    [$data, $validationErrors] = validateSchedule($_POST, $masterId);

    if ($validationErrors === []) {
        if (array_filter(findSchedulesByMaster($masterId), static fn (array $s): bool => (int) $s['day_of_week'] === (int) $data['day_of_week']) !== []) {
            $validationErrors['day_of_week'] = 'На этот день недели уже задан график. Отредактируйте существующую строку.';
        }
    }
    if ($validationErrors === []) {
        try {
            createSchedule($data);
            flash('Рабочий день добавлен в график.');
            redirect('schedules.php?master_id=' . $masterId);
        } catch (PDOException $exception) {
            $validationErrors['form'] = friendlyDbError($exception);
        }
    }

    keepErrors($validationErrors);
    rememberOld($_POST);
    redirect('schedule_add.php?master_id=' . $masterId);
}

renderHeader('Добавить день в график', 'masters');
?>
<p class="breadcrumbs">
    <a href="index.php">Мастера</a> &rarr;
    <a href="schedules.php?master_id=<?= (int) $masterId ?>">График: <?= h($master['full_name']) ?></a> &rarr; Добавить день
</p>
<h1>Добавить день в график — <?= h($master['full_name']) ?></h1>

<?php renderErrors($errors); ?>

<form class="form" method="post" action="schedule_add.php?master_id=<?= (int) $masterId ?>" novalidate>
    <?php require __DIR__ . '/_schedule_fields.php'; ?>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Сохранить</button>
        <a class="btn" href="schedules.php?master_id=<?= (int) $masterId ?>">Отмена</a>
    </div>
</form>
<?php
renderFooter();

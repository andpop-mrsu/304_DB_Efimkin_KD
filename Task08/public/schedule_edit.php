<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$id = positiveInt($_GET['id'] ?? $_POST['id'] ?? null);
$schedule = $id !== null ? findSchedule($id) : false;
if ($schedule === false) {
    http_response_code(404);
    renderHeader('Строка графика не найдена', 'masters');
    echo '<h1>Строка графика не найдена</h1><p><a class="btn" href="index.php">К списку мастеров</a></p>';
    renderFooter();
    exit;
}

$masterId = (int) $schedule['master_id'];
$master = findMaster($masterId);
if ($master === false) {
    http_response_code(404);
    renderHeader('Мастер не найден', 'masters');
    exit;
}

$errors = takeErrors();
$form = [
    'day_of_week' => old('day_of_week', (string) $schedule['day_of_week']),
    'start_time' => old('start_time', $schedule['start_time']),
    'end_time' => old('end_time', $schedule['end_time']),
    'is_working' => old('is_working', (string) $schedule['is_working']),
];
clearOld();

if (isPost()) {
    [$data, $validationErrors] = validateSchedule($_POST, $masterId, $id);

    if ($validationErrors === []) {
        try {
            updateSchedule($id, $data);
            flash('Строка графика сохранена.');
            redirect('schedules.php?master_id=' . $masterId);
        } catch (PDOException $exception) {
            $validationErrors['form'] = friendlyDbError($exception);
        }
    }

    keepErrors($validationErrors);
    rememberOld($_POST);
    redirect('schedule_edit.php?id=' . $id);
}

renderHeader('Редактировать день графика', 'masters');
?>
<p class="breadcrumbs">
    <a href="index.php">Мастера</a> &rarr;
    <a href="schedules.php?master_id=<?= (int) $masterId ?>">График: <?= h($master['full_name']) ?></a> &rarr; Редактировать
</p>
<h1>Редактировать день графика — <?= h($master['full_name']) ?></h1>

<?php renderErrors($errors); ?>

<form class="form" method="post" action="schedule_edit.php?id=<?= (int) $id ?>" novalidate>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <?php require __DIR__ . '/_schedule_fields.php'; ?>

    <div class="form-actions">
        <button class="btn btn-primary" type="submit">Сохранить изменения</button>
        <a class="btn" href="schedules.php?master_id=<?= (int) $masterId ?>">Отмена</a>
    </div>
</form>
<?php
renderFooter();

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

if (isPost()) {
    if (($schedule['is_working'] ?? 1) == 1) {
        $activeCount = dbFetchOne(
            "SELECT COUNT(*) AS cnt
               FROM appointments a
              WHERE a.master_id = CAST(:master_id AS INTEGER)
                AND a.status IN ('planned', 'confirmed')
                AND (CASE CAST(strftime('%w', a.start_at) AS INTEGER)
                         WHEN 0 THEN 7
                         ELSE CAST(strftime('%w', a.start_at) AS INTEGER)
                     END) = CAST(:day AS INTEGER)",
            ['master_id' => $masterId, 'day' => (int) $schedule['day_of_week']]
        );
        if ($activeCount !== false && (int) $activeCount['cnt'] > 0) {
            flash('Нельзя удалить рабочий день: на него есть предварительные записи. Сначала отмените их или отметьте день как выходной.', 'error');
            redirect('schedules.php?master_id=' . $masterId);
        }
    }

    if (($_POST['confirm'] ?? '') === '1') {
        try {
            deleteSchedule($id);
            flash('Строка графика удалена.');
        } catch (PDOException $exception) {
            flash(friendlyDbError($exception), 'error');
        }
    } else {
        flash('Удаление отменено.', 'error');
    }
    redirect('schedules.php?master_id=' . $masterId);
}

renderHeader('Удалить день графика', 'masters');
?>
<p class="breadcrumbs">
    <a href="index.php">Мастера</a> &rarr;
    <a href="schedules.php?master_id=<?= (int) $masterId ?>">График: <?= h($master['full_name'] ?? '') ?></a> &rarr; Удалить
</p>
<h1>Удалить строку графика?</h1>

<dl class="details">
    <dt>Мастер</dt><dd><?= h($master['full_name'] ?? '—') ?></dd>
    <dt>День недели</dt><dd><?= h(weekdayLabel((int) $schedule['day_of_week'])) ?></dd>
    <dt>Время</dt><dd><?= h(formatTime($schedule['start_time'])) ?> — <?= h(formatTime($schedule['end_time'])) ?></dd>
    <dt>Рабочий день</dt><dd><?= (int) $schedule['is_working'] === 1 ? 'Рабочий' : 'Выходной' ?></dd>
</dl>

<?php if ((int) $schedule['is_working'] === 1): ?>
    <div class="alert alert-error">
        Перед удалением убедитесь, что на этот день недели у мастера нет предварительных записей.
    </div>
<?php endif; ?>

<form method="post" action="schedule_delete.php?id=<?= (int) $id ?>">
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <button class="btn btn-danger" type="submit" name="confirm" value="1">Да, удалить</button>
    <button class="btn" type="submit" name="confirm" value="0">Отмена</button>
</form>
<?php
renderFooter();

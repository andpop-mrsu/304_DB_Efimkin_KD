<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$masterId = positiveInt($_GET['master_id'] ?? null);
if ($masterId === null || ($master = findMaster($masterId)) === false) {
    http_response_code(404);
    renderHeader('Мастер не найден', 'masters');
    echo '<h1>Мастер не найден</h1><p>Запись с таким номером отсутствует в базе.</p>'
        . '<p><a class="btn" href="index.php">К списку мастеров</a></p>';
    renderFooter();
    exit;
}

$schedules = findSchedulesByMaster($masterId);

renderHeader('График работы: ' . $master['full_name'], 'masters');
?>
<p class="breadcrumbs"><a href="index.php">Мастера</a> &rarr; График работы: <?= h($master['full_name']) ?></p>
<h1>График работы — <?= h($master['full_name']) ?></h1>

<dl class="details">
    <dt>Специализация</dt><dd><?= h(specializationLabel($master['gender_scope'])) ?></dd>
    <dt>Статус</dt>
    <dd>
        <?php if ($master['dismissal_date'] !== null): ?>
            <span class="badge badge-dismissed">Уволен <?= h(formatDate($master['dismissal_date'])) ?></span>
        <?php else: ?>
            <span class="badge badge-done">Работает</span>
        <?php endif; ?>
    </dd>
    <dt>Телефон</dt><dd><?= h($master['phone'] ?? '—') ?></dd>
</dl>

<table>
    <thead>
        <tr>
            <th>День недели</th>
            <th>Начало работы</th>
            <th>Окончание работы</th>
            <th>Рабочий день</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($schedules === []): ?>
            <tr>
                <td colspan="5" class="empty">График не задан. Добавьте рабочие дни мастера.</td>
            </tr>
        <?php endif; ?>
        <?php foreach ($schedules as $schedule): ?>
            <tr>
                <td><?= h(weekdayLabel((int) $schedule['day_of_week'])) ?></td>
                <td><?= h(formatTime($schedule['start_time'])) ?></td>
                <td><?= h(formatTime($schedule['end_time'])) ?></td>
                <td>
                    <?php if ((int) $schedule['is_working'] === 1): ?>
                        <span class="badge badge-done">Рабочий</span>
                    <?php else: ?>
                        <span class="badge badge-cancelled">Выходной</span>
                    <?php endif; ?>
                </td>
                <td class="actions">
                    <a class="btn" href="schedule_edit.php?id=<?= (int) $schedule['id'] ?>">Редактировать</a>
                    <a class="btn" href="schedule_delete.php?id=<?= (int) $schedule['id'] ?>">Удалить</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<p class="legend">
    Рабочих дней: <strong><?= count(array_filter($schedules, static fn (array $s): bool => (int) $s['is_working'] === 1)) ?></strong>
</p>

<div class="toolbar">
    <a class="btn" href="index.php">К списку мастеров</a>
    <a class="btn btn-primary" href="schedule_add.php?master_id=<?= (int) $masterId ?>">+ Добавить день</a>
</div>
<?php
renderFooter();

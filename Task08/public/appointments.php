<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$appointments = findAllAppointments();

renderHeader('Предварительные записи', 'appointments');
?>
<h1>Предварительные записи</h1>
<p class="lead">
    Все записи к мастерам, отсортированные по дате и времени визита.
</p>

<table>
    <thead>
        <tr>
            <th>Дата и время</th>
            <th>Клиент</th>
            <th>Мастер</th>
            <th>Услуги</th>
            <th class="num">Длительность, мин</th>
            <th>Статус</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($appointments === []): ?>
            <tr>
                <td colspan="7" class="empty">Предварительных записей пока нет.</td>
            </tr>
        <?php endif; ?>
        <?php foreach ($appointments as $item): ?>
            <tr>
                <td><?= h(formatDateTime($item['start_at'])) ?></td>
                <td><?= h($item['client_name']) ?></td>
                <td><?= h($item['master_name']) ?></td>
                <td><?= h($item['services'] ?? '—') ?></td>
                <td class="num"><?= (int) $item['duration_min'] ?></td>
                <td><span class="badge badge-<?= h($item['status']) ?>"><?= h(appointmentStatusLabel($item['status'])) ?></span></td>
                <td class="actions">
                    <?php if (in_array($item['status'], ACTIVE_APPOINTMENT_STATUSES, true)): ?>
                        <form class="inline-form" method="post" action="appointment_status.php">
                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <button class="btn btn-success" type="submit" name="status" value="done">Выполнена</button>
                        </form>
                        <form class="inline-form" method="post" action="appointment_status.php">
                            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                            <button class="btn" type="submit" name="status" value="cancelled">Отменить</button>
                        </form>
                    <?php endif; ?>
                    <a class="btn btn-danger" href="appointment_delete.php?id=<?= (int) $item['id'] ?>">Удалить</a>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="toolbar">
    <a class="btn" href="index.php">К списку мастеров</a>
    <a class="btn btn-primary" href="booking.php">+ Записать клиента</a>
</div>
<?php
renderFooter();

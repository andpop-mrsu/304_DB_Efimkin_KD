<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$masters = findAllMasters();

renderHeader('Мастера парикмахерской', 'masters');
?>
<h1>Мастера парикмахерской</h1>
<p class="lead">
    Список отсортирован по фамилии. Для каждого мастера доступны редактирование персональных данных,
    удаление, график работы и список выполненных работ.
</p>

<table>
    <thead>
        <tr>
            <th>№</th>
            <th>Фамилия</th>
            <th>Имя</th>
            <th>Отчество</th>
            <th>Телефон</th>
            <th>Специализация</th>
            <th>Дата приёма</th>
            <th>Статус</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($masters as $master): ?>
            <tr>
                <td><?= (int) $master['id'] ?></td>
                <td><strong><?= h($master['last_name']) ?></strong></td>
                <td><?= h($master['first_name']) ?></td>
                <td><?= h($master['middle_name'] ?? '') ?></td>
                <td><?= h($master['phone'] ?? '—') ?></td>
                <td>
                    <span class="badge badge-<?= h($master['gender_scope']) ?>">
                        <?= h(specializationLabel($master['gender_scope'])) ?>
                    </span>
                </td>
                <td><?= h(formatDate($master['hire_date'])) ?></td>
                <td>
                    <?php if ($master['dismissal_date'] !== null): ?>
                        <span class="badge badge-dismissed">Уволен <?= h(formatDate($master['dismissal_date'])) ?></span>
                    <?php else: ?>
                        <span class="badge badge-done">Работает</span>
                    <?php endif; ?>
                </td>
                <td class="actions">
                    <a class="btn" href="master_edit.php?id=<?= (int) $master['id'] ?>">Редактировать</a>
                    <a class="btn" href="master_delete.php?id=<?= (int) $master['id'] ?>">Удалить</a>
                    <a class="btn" href="schedules.php?master_id=<?= (int) $master['id'] ?>">График</a>
                    <a class="btn" href="master_works.php?id=<?= (int) $master['id'] ?>">Выполненные работы</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($masters === []): ?>
            <tr>
                <td colspan="9" class="empty">Мастеров пока нет. Добавьте первую запись.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<div class="toolbar">
    <span class="muted">Всего мастеров: <?= count($masters) ?></span>
    <a class="btn btn-primary" href="master_create.php">+ Добавить</a>
</div>
<?php
renderFooter();

<?php

declare(strict_types=1);

require __DIR__ . '/_init.php';

$id = positiveInt($_GET['id'] ?? null);
if ($id === null || ($master = findMaster($id)) === false) {
    http_response_code(404);
    renderHeader('Мастер не найден', 'masters');
    echo '<h1>Мастер не найден</h1><p>Запись с таким номером отсутствует в базе.</p>'
        . '<p><a class="btn" href="index.php">К списку мастеров</a></p>';
    renderFooter();
    exit;
}

$works = findMasterCompletedServices($id);
$total = array_sum(array_map(static fn (array $row): float => (float) $row['price'] * (int) $row['qty'], $works));

renderHeader('Выполненные работы: ' . $master['full_name'], 'masters');
?>
<p class="breadcrumbs"><a href="index.php">Мастера</a> &rarr; Выполненные работы: <?= h($master['full_name']) ?></p>
<h1>Выполненные работы — <?= h($master['full_name']) ?></h1>

<dl class="details">
    <dt>Специализация</dt><dd><?= h(specializationLabel($master['gender_scope'])) ?></dd>
    <dt>Телефон</dt><dd><?= h($master['phone'] ?? '—') ?></dd>
    <dt>Дата приёма</dt><dd><?= h(formatDate($master['hire_date'])) ?></dd>
    <dt>Статус</dt>
    <dd>
        <?php if ($master['dismissal_date'] !== null): ?>
            <span class="badge badge-dismissed">Уволен <?= h(formatDate($master['dismissal_date'])) ?></span>
        <?php else: ?>
            <span class="badge badge-done">Работает</span>
        <?php endif; ?>
    </dd>
</dl>

<table>
    <thead>
        <tr>
            <th>Дата и время</th>
            <th>Клиент</th>
            <th>Услуга</th>
            <th class="num">Цена, руб.</th>
            <th class="num">Количество</th>
            <th class="num">Стоимость, руб.</th>
            <th class="num">Длительность, мин</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($works === []): ?>
            <tr>
                <td colspan="7" class="empty">У этого мастера ещё нет выполненных работ.</td>
            </tr>
        <?php endif; ?>
        <?php foreach ($works as $work): ?>
            <tr>
                <td><?= h(formatDateTime($work['visited_at'])) ?></td>
                <td><?= h($work['client_name']) ?></td>
                <td><?= h($work['service_name']) ?></td>
                <td class="num"><?= h(formatMoney($work['price'])) ?></td>
                <td class="num"><?= (int) $work['qty'] ?></td>
                <td class="num"><?= h(formatMoney((float) $work['price'] * (int) $work['qty'])) ?></td>
                <td class="num"><?= (int) $work['duration_min'] ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<p class="legend">
    Всего позиций: <strong><?= count($works) ?></strong>,
    общая стоимость: <strong><?= h(formatMoney($total)) ?></strong>
</p>

<p style="margin-top:18px">
    <a class="btn" href="schedules.php?master_id=<?= (int) $id ?>">График работы</a>
    <a class="btn" href="index.php">К списку мастеров</a>
</p>
<?php
renderFooter();

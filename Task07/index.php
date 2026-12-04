<?php

declare(strict_types=1);

require __DIR__ . '/lib.php';

$pdo = createConnection();

$masters = fetchMasters($pdo);

$selectedMasterId = readMasterId($_GET['master_id'] ?? null, $masters);

$services = fetchServices($pdo, $selectedMasterId);

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Услуги мастеров парикмахерской</title>
    <style>
        body {
            font-family: "Helvetica Neue", Arial, sans-serif;
            margin: 32px;
            color: #222;
        }

        h1 {
            font-size: 22px;
            margin-bottom: 20px;
        }

        form {
            margin-bottom: 20px;
        }

        label {
            margin-right: 8px;
        }

        select, button {
            font-size: 14px;
            padding: 4px 8px;
        }

        table {
            border-collapse: collapse;
            font-size: 14px;
            min-width: 720px;
        }

        th, td {
            border: 1px solid #bbb;
            padding: 6px 10px;
            text-align: left;
        }

        th {
            background: #f0f0f0;
        }

        td.number, th.number {
            text-align: right;
            white-space: nowrap;
        }

        tbody tr:nth-child(even) {
            background: #fafafa;
        }

        .empty {
            padding: 12px 0;
            color: #a00;
        }

        .summary {
            margin-top: 12px;
            font-size: 14px;
        }
    </style>
</head>
<body>

<h1>Услуги, оказанные мастерами парикмахерской</h1>

<form method="get" action="index.php">
    <label for="master_id">Мастер:</label>
    <select name="master_id" id="master_id">
        <option value="">Все мастера</option>
        <?php foreach ($masters as $master): ?>
            <option value="<?= (int) $master['id'] ?>"
                <?php if ($master['id'] === $selectedMasterId): ?>selected<?php endif; ?>>
                <?= htmlspecialchars($master['full_name'], ENT_QUOTES, 'UTF-8') ?>
                <?php if ($master['dismissal_date'] !== null): ?>(уволен)<?php endif; ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Показать</button>
</form>

<?php if ($services === []): ?>
    <p class="empty">Нет данных об оказанных услугах.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th class="number">№ мастера</th>
                <th>ФИО мастера</th>
                <th>Дата работы</th>
                <th>Услуга</th>
                <th class="number">Стоимость, руб.</th>
            </tr>
        </thead>
        <tbody>
            <?php $total = 0.0; ?>
            <?php foreach ($services as $service): ?>
                <?php $total += (float) $service['price']; ?>
                <tr>
                    <td class="number"><?= (int) $service['master_id'] ?></td>
                    <td><?= htmlspecialchars($service['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars(date('d.m.Y', strtotime($service['visited_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($service['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="number"><?= htmlspecialchars(formatMoney($service['price']), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p class="summary">
        Всего записей: <?= count($services) ?>,
        общая стоимость: <?= htmlspecialchars(formatMoney($total), ENT_QUOTES, 'UTF-8') ?> руб.
    </p>
<?php endif; ?>

</body>
</html>

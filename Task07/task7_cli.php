<?php

declare(strict_types=1);

require __DIR__ . '/lib.php';

const COLUMN_TITLES = ['№ мастера', 'ФИО мастера', 'Дата работы', 'Услуга', 'Стоимость, руб.'];

/**
 * Ширина строки в позициях моноширинного вывода.
 */
function displayWidth(string $value): int
{
    return (int) mb_strwidth($value, 'UTF-8');
}

function pad(string $value, int $width): string
{
    return $value . str_repeat(' ', max(0, $width - displayWidth($value)));
}

/**
 * Рисует таблицу псевдографикой.
 */
function renderTable(array $titles, array $rows): string
{
    $widths = [];
    foreach ($titles as $index => $title) {
        $widths[$index] = displayWidth($title);
    }

    foreach ($rows as $row) {
        foreach ($row as $index => $cell) {
            $widths[$index] = max($widths[$index], displayWidth((string) $cell));
        }
    }

    $separator = '+'
        . implode('+', array_map(static fn (int $w): string => str_repeat('-', $w + 2), $widths))
        . '+';

    $drawRow = static function (array $cells) use ($widths): string {
        $parts = [];
        foreach ($cells as $index => $cell) {
            $parts[] = ' ' . pad((string) $cell, $widths[$index]) . ' ';
        }

        return '|' . implode('|', $parts) . '|';
    };

    $lines = [$separator, $drawRow($titles), $separator];
    foreach ($rows as $row) {
        $lines[] = $drawRow($row);
    }
    $lines[] = $separator;

    return implode(PHP_EOL, $lines) . PHP_EOL;
}

function askInput(string $prompt): string
{
    fwrite(STDOUT, $prompt);

    return rtrim((string) fgets(STDIN), "\r\n");
}

/**
 * Запрашивает номер мастера с клавиатуры до корректного ввода.
 * Пустая строка означает вывод по всем мастерам.
 */
function askMasterId(array $masters): ?int
{
    $availableIds = array_map(static fn (array $master): int => (int) $master['id'], $masters);

    while (true) {
        $input = trim(askInput('Введите номер мастера или нажмите Enter для вывода всех: '));

        if ($input === '') {
            return null;
        }

        if (!preg_match('/^\d+$/', $input)) {
            fwrite(STDOUT, 'Ошибка: номер мастера должен быть целым положительным числом. Повторите ввод.' . PHP_EOL);
            continue;
        }

        $candidate = (int) $input;
        if (!in_array($candidate, $availableIds, true)) {
            fwrite(STDOUT, sprintf('Ошибка: мастера с номером %d нет в базе. Повторите ввод.%s', $candidate, PHP_EOL));
            continue;
        }

        return $candidate;
    }
}

function main(): int
{
    try {
        $pdo = createConnection();
        $masters = fetchMasters($pdo);
    } catch (PDOException $exception) {
        fwrite(STDERR, 'Ошибка работы с базой данных: ' . $exception->getMessage() . PHP_EOL);
        fwrite(STDERR, 'Убедитесь, что база создана скриптом db_init.sql.' . PHP_EOL);

        return 1;
    }

    if ($masters === []) {
        fwrite(STDERR, 'В базе данных нет мастеров.' . PHP_EOL);

        return 1;
    }

    fwrite(STDOUT, 'Мастера парикмахерской (номер — ФИО):' . PHP_EOL);
    foreach ($masters as $master) {
        $status = $master['dismissal_date'] === null ? '' : ' (уволен)';
        fwrite(STDOUT, sprintf('  %3d — %s%s%s', $master['id'], $master['full_name'], $status, PHP_EOL));
    }

    $masterId = askMasterId($masters);

    $services = fetchServices($pdo, $masterId);
    if ($services === []) {
        fwrite(STDOUT, 'Нет данных об оказанных услугах.' . PHP_EOL);

        return 0;
    }

    $rows = [];
    foreach ($services as $service) {
        $rows[] = [
            $service['master_id'],
            $service['full_name'],
            date('d.m.Y', strtotime($service['visited_at'])),
            $service['service_name'],
            formatMoney($service['price']),
        ];
    }

    fwrite(STDOUT, renderTable(COLUMN_TITLES, $rows));

    return 0;
}

exit(main());

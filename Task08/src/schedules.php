<?php

declare(strict_types=1);

const WEEKDAYS = [
    1 => 'Понедельник',
    2 => 'Вторник',
    3 => 'Среда',
    4 => 'Четверг',
    5 => 'Пятница',
    6 => 'Суббота',
    7 => 'Воскресенье',
];

function weekdayLabel(int $day): string
{
    return WEEKDAYS[$day] ?? (string) $day;
}

function findSchedulesByMaster(int $masterId): array
{
    return dbFetchAll(
        'SELECT id, master_id, day_of_week, start_time, end_time, is_working
           FROM master_schedules
          WHERE master_id = :master_id
          ORDER BY day_of_week',
        ['master_id' => $masterId]
    );
}

function findSchedule(int $id): array|false
{
    return dbFetchOne('SELECT * FROM master_schedules WHERE id = :id', ['id' => $id]);
}

function validateSchedule(array $input, int $masterId, ?int $currentId = null): array
{
    $errors = [];
    $dayOfWeek = (string) ($input['day_of_week'] ?? '');
    $startTime = trim((string) ($input['start_time'] ?? ''));
    $endTime = trim((string) ($input['end_time'] ?? ''));
    $isWorking = (string) ($input['is_working'] ?? '1');

    if (!array_key_exists((int) $dayOfWeek, WEEKDAYS) || !in_array($dayOfWeek, ['1', '2', '3', '4', '5', '6', '7'], true)) {
        $errors['day_of_week'] = 'Выберите день недели.';
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $startTime)) {
        $errors['start_time'] = 'Время начала в формате ЧЧ:ММ.';
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $endTime)) {
        $errors['end_time'] = 'Время окончания в формате ЧЧ:ММ.';
    }
    if ($errors === [] && $endTime <= $startTime) {
        $errors['end_time'] = 'Время окончания должно быть больше времени начала.';
    }
    if (!in_array($isWorking, ['0', '1'], true)) {
        $errors['is_working'] = 'Некорректный признак рабочего дня.';
    }
    if ($errors === []) {
        $duplicate = dbFetchOne(
            'SELECT id FROM master_schedules WHERE master_id = :master_id AND day_of_week = :day AND id <> :id',
            ['master_id' => $masterId, 'day' => (int) $dayOfWeek, 'id' => $currentId ?? 0]
        );
        if ($duplicate !== false) {
            $errors['day_of_week'] = 'На этот день недели уже задан график. Отредактируйте существующую строку.';
        }
    }

    $data = [
        'master_id' => $masterId,
        'day_of_week' => (int) $dayOfWeek,
        'start_time' => substr($startTime, 0, 5),
        'end_time' => substr($endTime, 0, 5),
        'is_working' => (int) $isWorking,
    ];

    return [$data, $errors];
}

function createSchedule(array $data): int
{
    dbExecute(
        'INSERT INTO master_schedules (master_id, day_of_week, start_time, end_time, is_working)
         VALUES (:master_id, :day_of_week, :start_time, :end_time, :is_working)',
        $data
    );

    return dbLastId();
}

function updateSchedule(int $id, array $data): void
{
    dbExecute(
        'UPDATE master_schedules
            SET day_of_week = :day_of_week,
                start_time = :start_time,
                end_time = :end_time,
                is_working = :is_working
          WHERE id = :id AND master_id = :master_id',
        $data + ['id' => $id]
    );
}

function deleteSchedule(int $id): void
{
    dbExecute('DELETE FROM master_schedules WHERE id = :id', ['id' => $id]);
}

<?php

declare(strict_types=1);

const APPOINTMENT_STATUS_LABELS = [
    'planned' => 'Запланирована',
    'confirmed' => 'Подтверждена',
    'done' => 'Выполнена',
    'cancelled' => 'Отменена',
    'no_show' => 'Не пришёл',
];

const ACTIVE_APPOINTMENT_STATUSES = ['planned', 'confirmed'];

function appointmentStatusLabel(string $status): string
{
    return APPOINTMENT_STATUS_LABELS[$status] ?? $status;
}

function findAllClients(): array
{
    return dbFetchAll(
        "SELECT c.id,
                c.last_name,
                c.first_name,
                c.gender,
                trim(c.last_name || ' ' || c.first_name) AS full_name
           FROM clients c
          ORDER BY c.last_name COLLATE NOCASE, c.first_name COLLATE NOCASE"
    );
}

function findClient(int $id): array|false
{
    return dbFetchOne('SELECT * FROM clients WHERE id = :id', ['id' => $id]);
}

/**
 * Возвращает формат даты и время начала записей мастера за день.
 */
function findBusyIntervals(int $masterId, string $date): array
{
    return dbFetchAll(
        "SELECT start_at, duration_min
           FROM appointments
          WHERE master_id = :master_id
            AND date(start_at) = :date
            AND status IN ('planned', 'confirmed', 'done')
            AND duration_min > 0",
        ['master_id' => $masterId, 'date' => $date]
    );
}

function findAppointment(int $id): array|false
{
    return dbFetchOne(
        "SELECT a.*,
                trim(m.last_name || ' ' || m.first_name || ' ' || COALESCE(m.middle_name, '')) AS master_name,
                trim(c.last_name || ' ' || c.first_name) AS client_name,
                c.gender AS client_gender,
                (SELECT s.name
                   FROM appointment_services aps
                   JOIN services s ON s.id = aps.service_id
                  WHERE aps.appointment_id = a.id
                  ORDER BY s.name
                  LIMIT 1) AS service_name,
                (SELECT GROUP_CONCAT(s.name, ', ')
                   FROM appointment_services aps
                   JOIN services s ON s.id = aps.service_id
                  WHERE aps.appointment_id = a.id) AS services
           FROM appointments a
           JOIN masters m ON m.id = a.master_id
           JOIN clients c ON c.id = a.client_id
          WHERE a.id = :id",
        ['id' => $id]
    );
}

/**
 * Все записи, отсортированные по дате и времени.
 */
function findAllAppointments(): array
{
    return dbFetchAll(
        "SELECT a.id,
                a.start_at,
                a.duration_min,
                a.status,
                a.comment,
                trim(m.last_name || ' ' || m.first_name || ' ' || COALESCE(m.middle_name, '')) AS master_name,
                trim(c.last_name || ' ' || c.first_name) AS client_name,
                (SELECT group_concat(s.name, ', ')
                   FROM appointment_services aps
                   JOIN services s ON s.id = aps.service_id
                  WHERE aps.appointment_id = a.id) AS services
           FROM appointments a
           JOIN masters m ON m.id = a.master_id
           JOIN clients c ON c.id = a.client_id
          ORDER BY a.start_at, a.id"
    );
}


function isBookableDate(string $date): bool
{
    if (!isValidDate($date)) {
        return false;
    }

    $now = new DateTimeImmutable('today');
    $max = $now->modify('+5 months');

    return $date >= $now->format('Y-m-d') && $date <= $max->format('Y-m-d');
}

function timeToMinutes(string $time): int
{
    [$hours, $minutes] = array_map('intval', explode(':', $time));

    return $hours * 60 + $minutes;
}

function minutesToTime(int $minutes): string
{
    return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
}

/**
 * Доступные интервалы мастера на выбранную дату для услуги заданной длительности.
 */
function calculateAvailableSlots(int $masterId, string $date, int $duration): array
{
    if ($duration <= 0 || !isBookableDate($date)) {
        return [];
    }

    $dayOfWeek = (int) date('N', strtotime($date));
    $schedule = dbFetchOne(
        'SELECT start_time, end_time, is_working
           FROM master_schedules
          WHERE master_id = :master_id AND day_of_week = :day',
        ['master_id' => $masterId, 'day' => $dayOfWeek]
    );

    if ($schedule === false || (int) $schedule['is_working'] !== 1) {
        return [];
    }

    $busy = [];
    foreach (findBusyIntervals($masterId, $date) as $interval) {
        $start = strtotime($interval['start_at']);
        $busy[] = [date('H:i', $start), timeToMinutes(date('H:i', $start)) + (int) $interval['duration_min']];
    }

    $slots = [];
    $startMinute = timeToMinutes($schedule['start_time']);
    $endMinute = timeToMinutes($schedule['end_time']);
    $nowLimit = date('Y-m-d') === $date ? timeToMinutes(date('H:i')) : -1;

    for ($minute = $startMinute; $minute + $duration <= $endMinute; $minute += 30) {
        $slotStart = $minute;
        $slotEnd = $minute + $duration;

        if ($slotStart <= $nowLimit) {
            continue;
        }

        $free = true;
        foreach ($busy as [$busyStart, $busyEnd]) {
            if ($slotStart < $busyEnd && $slotEnd > $busyStart) {
                $free = false;
                break;
            }
        }
        if ($free) {
            $slots[] = minutesToTime($slotStart);
        }
    }

    return $slots;
}

/**
 * Проверяет возможность записи и собирает данные для сохранения.
 */
function validateAppointment(array $input): array
{
    $errors = [];
    $serviceId = positiveInt((string) ($input['service_id'] ?? ''));
    $masterId = positiveInt((string) ($input['master_id'] ?? ''));
    $clientId = positiveInt((string) ($input['client_id'] ?? ''));
    $date = trim((string) ($input['visit_date'] ?? ''));
    $time = trim((string) ($input['visit_time'] ?? ''));
    $comment = trim((string) ($input['comment'] ?? ''));

    if ($serviceId === null) {
        $errors['service_id'] = 'Выберите услугу.';
    }
    if ($masterId === null) {
        $errors['master_id'] = 'Выберите мастера.';
    }
    if ($clientId === null) {
        $errors['client_id'] = 'Выберите клиента.';
    }
    if (!isBookableDate($date)) {
        $errors['visit_date'] = 'Выберите дату в пределах ближайших пяти месяцев, не ранее сегодняшней.';
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $time) || timeToMinutes($time) >= 24 * 60) {
        $errors['visit_time'] = 'Выберите время из доступных интервалов.';
    }
    if (mb_strlen($comment) > 300) {
        $errors['comment'] = 'Комментарий слишком длинный (не более 300 символов).';
    }

    $service = $serviceId !== null ? findService($serviceId) : false;
    if ($serviceId !== null && ($service === false || (int) $service['is_active'] !== 1)) {
        $errors['service_id'] = 'Услуга не найдена или неактивна.';
    }

    $master = $masterId !== null ? findMaster($masterId) : false;
    if ($masterId !== null) {
        if ($master === false) {
            $errors['master_id'] = 'Мастер не найден.';
        } elseif ($master['dismissal_date'] !== null) {
            $errors['master_id'] = 'Мастер уволен — к нему нельзя записать клиента.';
        } elseif ($service !== false) {
            $provides = dbFetchOne(
                'SELECT 1 FROM master_services WHERE master_id = :master_id AND service_id = :service_id',
                ['master_id' => $masterId, 'service_id' => $serviceId]
            );
            if ($provides === false) {
                $errors['master_id'] = 'Мастер не оказывает выбранную услугу.';
            } elseif ($service['target_gender'] !== 'all' && $master['gender_scope'] !== 'all' && $service['target_gender'] !== $master['gender_scope']) {
                $errors['master_id'] = 'Специализация мастера не подходит для выбранной услуги.';
            }
        }
    }

    $client = $clientId !== null ? findClient($clientId) : false;
    if ($clientId !== null && $client === false) {
        $errors['client_id'] = 'Клиент не найден.';
    }
    if ($client !== false && $master !== false) {
        $inactive = in_array($master['gender_scope'], ['male', 'female'], true)
            && $service !== false
            && $service['target_gender'] === 'all'
            && $master['gender_scope'] !== $client['gender'];
        if ($inactive) {
            $errors['client_id'] = 'Мастер не обслуживает клиентов такого пола.';
        }
    }

    if ($errors === [] && $masterId !== null && $service !== false && $time !== '') {
        $available = calculateAvailableSlots($masterId, $date, (int) $service['duration_min']);
        if (!in_array($time, $available, true)) {
            $errors['visit_time'] = 'Это время уже занято или не входит в график мастера. Выберите другой интервал.';
        }
    }

    $data = [
        'client_id' => $clientId,
        'master_id' => $masterId,
        'service_id' => $serviceId,
        'start_at' => $date . ' ' . $time,
        'duration_min' => $service !== false ? (int) $service['duration_min'] : 0,
        'comment' => $comment === '' ? null : $comment,
        'status' => 'planned',
    ];

    return [$data, $errors];
}

function createAppointment(array $data): int
{
    return dbTransaction(static function () use ($data): int {
        dbExecute(
            "INSERT INTO appointments (client_id, master_id, start_at, duration_min, status, comment)
             VALUES (:client_id, :master_id, :start_at, :duration_min, :status, :comment)",
            [
                'client_id' => $data['client_id'],
                'master_id' => $data['master_id'],
                'start_at' => $data['start_at'],
                'duration_min' => $data['duration_min'],
                'status' => $data['status'],
                'comment' => $data['comment'],
            ]
        );
        $appointmentId = dbLastId();
        dbExecute(
            'INSERT INTO appointment_services (appointment_id, service_id) VALUES (:appointment_id, :service_id)',
            ['appointment_id' => $appointmentId, 'service_id' => $data['service_id']]
        );

        return $appointmentId;
    });
}

function updateAppointmentStatus(int $id, string $status): void
{
    if (!array_key_exists($status, APPOINTMENT_STATUS_LABELS)) {
        return;
    }
    dbExecute('UPDATE appointments SET status = :status WHERE id = :id', ['status' => $status, 'id' => $id]);
}

function deleteAppointment(int $id): void
{
    dbExecute('DELETE FROM appointments WHERE id = :id', ['id' => $id]);
}

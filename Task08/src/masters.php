<?php

declare(strict_types=1);

const SPECIALIZATION_LABELS = [
    'male' => 'Мужской мастер',
    'female' => 'Женский мастер',
    'all' => 'Универсал',
];

function specializationLabel(string $value): string
{
    return SPECIALIZATION_LABELS[$value] ?? $value;
}

/**
 * Список всех мастеров, отсортированный по фамилии.
 */
function findAllMasters(): array
{
    return dbFetchAll(
        "SELECT m.id,
                m.last_name,
                m.first_name,
                m.middle_name,
                m.phone,
                m.gender_scope,
                m.hire_date,
                m.dismissal_date,
                trim(m.last_name || ' ' || m.first_name || ' ' || COALESCE(m.middle_name, '')) AS full_name,
                (SELECT COUNT(*) FROM visits v WHERE v.master_id = m.id) AS visits_count,
                (SELECT COUNT(*) FROM master_schedules s WHERE s.master_id = m.id AND s.is_working = 1) AS working_days
           FROM masters m
          ORDER BY m.last_name COLLATE NOCASE, m.first_name COLLATE NOCASE, m.id"
    );
}

function findMaster(int $id): array|false
{
    return dbFetchOne(
        "SELECT m.*,
                trim(m.last_name || ' ' || m.first_name || ' ' || COALESCE(m.middle_name, '')) AS full_name
           FROM masters m
          WHERE m.id = :id",
        ['id' => $id]
    );
}


/**
 * Валидирует данные мастера и возвращает [данные, ошибки].
 */
function validateMaster(array $input, ?int $currentId = null): array
{
    $errors = [];

    $lastName = trim((string) ($input['last_name'] ?? ''));
    $firstName = trim((string) ($input['first_name'] ?? ''));
    $middleName = trim((string) ($input['middle_name'] ?? ''));
    $phone = trim((string) ($input['phone'] ?? ''));
    $genderScope = trim((string) ($input['gender_scope'] ?? ''));
    $hireDate = trim((string) ($input['hire_date'] ?? ''));
    $dismissalDate = trim((string) ($input['dismissal_date'] ?? ''));

    if ($lastName === '') {
        $errors['last_name'] = 'Укажите фамилию.';
    } elseif (mb_strlen($lastName) > 80) {
        $errors['last_name'] = 'Фамилия не должна превышать 80 символов.';
    }
    if ($firstName === '') {
        $errors['first_name'] = 'Укажите имя.';
    } elseif (mb_strlen($firstName) > 80) {
        $errors['first_name'] = 'Имя не должно превышать 80 символов.';
    }
    if (mb_strlen($middleName) > 80) {
        $errors['middle_name'] = 'Отчество не должно превышать 80 символов.';
    }
    if ($phone !== '' && !preg_match('/^\+?\d{7,15}$/', $phone)) {
        $errors['phone'] = 'Телефон: от 7 до 15 цифр, можно с «+» в начале.';
    }
    if (!array_key_exists($genderScope, SPECIALIZATION_LABELS)) {
        $errors['gender_scope'] = 'Выберите специализацию.';
    }
    if (!isValidDate($hireDate)) {
        $errors['hire_date'] = 'Укажите дату приёма в формате ГГГГ-ММ-ДД.';
    }
    if ($dismissalDate !== '' && !isValidDate($dismissalDate)) {
        $errors['dismissal_date'] = 'Дата увольнения должна быть в формате ГГГГ-ММ-ДД.';
    }
    if ($errors === [] && $dismissalDate !== '' && $dismissalDate < $hireDate) {
        $errors['dismissal_date'] = 'Дата увольнения не может быть раньше даты приёма.';
    }
    if ($errors === [] && $phone !== '') {
        $duplicate = dbFetchOne(
            'SELECT id FROM masters WHERE phone = :phone AND id <> :id',
            ['phone' => $phone, 'id' => $currentId ?? 0]
        );
        if ($duplicate !== false) {
            $errors['phone'] = 'Мастер с таким телефоном уже есть.';
        }
    }

    $data = [
        'last_name' => $lastName,
        'first_name' => $firstName,
        'middle_name' => $middleName === '' ? null : $middleName,
        'phone' => $phone === '' ? null : $phone,
        'gender_scope' => $genderScope,
        'hire_date' => $hireDate,
        'dismissal_date' => $dismissalDate === '' ? null : $dismissalDate,
    ];

    return [$data, $errors];
}

function isValidDate(string $value): bool
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    return $date !== false && $date->format('Y-m-d') === $value;
}

function createMaster(array $data): int
{
    return dbTransaction(static function () use ($data): int {
        dbExecute(
            'INSERT INTO masters (last_name, first_name, middle_name, phone, gender_scope, hire_date, dismissal_date)
             VALUES (:last_name, :first_name, :middle_name, :phone, :gender_scope, :hire_date, :dismissal_date)',
            $data
        );
        $masterId = dbLastId();

        dbExecute(
            'INSERT INTO master_salary_rates (master_id, effective_from, salary_percent)
             VALUES (:master_id, :effective_from, 30)',
            ['master_id' => $masterId, 'effective_from' => $data['hire_date']]
        );

        return $masterId;
    });
}

function updateMaster(int $id, array $data): void
{
    dbTransaction(static function () use ($id, $data): void {
        dbExecute(
            'UPDATE masters
                SET last_name = :last_name,
                    first_name = :first_name,
                    middle_name = :middle_name,
                    phone = :phone,
                    gender_scope = :gender_scope,
                    hire_date = :hire_date,
                    dismissal_date = :dismissal_date
              WHERE id = :id',
            $data + ['id' => $id]
        );

        if ($data['dismissal_date'] !== null) {
            dbExecute(
                "UPDATE appointments
                    SET status = 'cancelled'
                  WHERE master_id = :id
                    AND status IN ('planned', 'confirmed')",
                ['id' => $id]
            );
// График мастера не меняем: дни остаются в базе для истории и возможного возврата на работу.
        }
    });
}

/**
 * Удаляет мастера, если его данные не используются в учёте работ.
 */
function deleteMaster(int $id): void
{
    dbExecute('DELETE FROM masters WHERE id = :id', ['id' => $id]);
}



/**
 * Проверяет, можно ли удалить мастера без нарушения ссылочной целостности.
 */
function masterDeleteBlockReason(int $id): ?string
{
    $row = dbFetchOne(
        "SELECT (SELECT COUNT(*) FROM visits WHERE master_id = :id1) AS visits_count,
                (SELECT COUNT(*) FROM payouts WHERE master_id = :id2) AS payouts_count",
        ['id1' => $id, 'id2' => $id]
    );
    if ($row === false) {
        return null;
    }
    if ((int) $row['visits_count'] > 0) {
        return 'Нельзя удалить мастера: в базе сохранились выполненные им работы ('
            . $row['visits_count'] . '). Вместо удаления укажите дату увольнения в карточке мастера — история работ сохранится.';
    }
    if ((int) $row['payouts_count'] > 0) {
        return 'Нельзя удалить мастера: по нему есть расчётные выплаты. Укажите дату увольнения в карточке мастера.';
    }

    return null;
}

<?php

declare(strict_types=1);

const DATABASE_PATH = __DIR__ . '/hairdressing.db';

/**
 * Создаёт подключение к базе данных через PDO.
 */
function createConnection(): PDO
{
    $pdo = new PDO('sqlite:' . DATABASE_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    return $pdo;
}

/**
 * Формирует список оказанных услуг по мастерам.
 */
function fetchServices(PDO $pdo, ?int $masterId = null): array
{
    $sql = 'SELECT m.id                AS master_id,
                   m.last_name         AS last_name,
                   m.first_name        AS first_name,
                   m.middle_name       AS middle_name,
                   v.visited_at        AS visited_at,
                   s.name              AS service_name,
                   vs.price * vs.qty   AS price
              FROM visit_services vs
              JOIN visits   v ON v.id = vs.visit_id
              JOIN masters  m ON m.id = v.master_id
              JOIN services s ON s.id = vs.service_id';

    if ($masterId === null) {
        $statement = $pdo->query(
            $sql . ' ORDER BY m.last_name, m.first_name, v.visited_at, s.name'
        );
    } else {
        $statement = $pdo->prepare(
            $sql . ' WHERE m.id = :master_id ORDER BY m.last_name, m.first_name, v.visited_at, s.name'
        );
        $statement->execute(['master_id' => $masterId]);
    }

    $rows = $statement->fetchAll();
    foreach ($rows as $index => $row) {
        $rows[$index]['full_name'] = formatFullName($row);
    }

    return $rows;
}

/**
 * Возвращает мастеров из базы для выбора номера.
 */
function fetchMasters(PDO $pdo): array
{
    $sql = 'SELECT m.id,
                   m.last_name   AS last_name,
                   m.first_name  AS first_name,
                   m.middle_name AS middle_name,
                   m.dismissal_date,
                   m.last_name || \' \' || m.first_name
                       || COALESCE(\' \' || m.middle_name, \'\') AS full_name
              FROM masters m
             ORDER BY m.last_name, m.first_name';

    return $pdo->query($sql)->fetchAll();
}

function formatFullName(array $master): string
{
    return trim(
        $master['last_name'] . ' ' . $master['first_name'] . ' ' . ($master['middle_name'] ?? '')
    );
}

function formatMoney(mixed $value): string
{
    return number_format((float) $value, 2, ',', ' ');
}

/**
 * Проверяет номер мастера, полученный от пользователя.
 */
function readMasterId(mixed $value, array $masters): ?int
{
    if ($value === null || $value === '') {
        return null;
    }

    if (!is_string($value) || !preg_match('/^\d+$/', $value)) {
        return null;
    }

    $candidate = (int) $value;
    $availableIds = array_map(static fn (array $master): int => (int) $master['id'], $masters);

    return in_array($candidate, $availableIds, true) ? $candidate : null;
}

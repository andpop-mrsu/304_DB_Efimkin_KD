<?php

declare(strict_types=1);

/**
 * Все активные услуги, отсортированные по категории и названию.
 */
function findAllServices(): array
{
    return dbFetchAll(
        'SELECT s.id,
                s.name,
                s.target_gender,
                s.duration_min,
                s.price,
                s.is_active,
                c.name AS category_name
           FROM services s
           JOIN service_categories c ON c.id = s.category_id
          WHERE s.is_active = 1
          ORDER BY c.name COLLATE NOCASE, s.name COLLATE NOCASE'
    );
}

function findService(int $id): array|false
{
    return dbFetchOne(
        'SELECT s.*, c.name AS category_name
           FROM services s
           JOIN service_categories c ON c.id = s.category_id
          WHERE s.id = :id',
        ['id' => $id]
    );
}

/**
 * Мастера, которые могут оказать услугу с учётом специализации и графика.
 */
function findMastersForService(int $serviceId): array
{
    return dbFetchAll(
        "SELECT m.id,
                trim(m.last_name || ' ' || m.first_name || ' ' || COALESCE(m.middle_name, '')) AS full_name,
                m.gender_scope,
                m.dismissal_date,
                s.target_gender
           FROM masters m
           JOIN master_services ms ON ms.master_id = m.id
           JOIN services s ON s.id = ms.service_id
          WHERE ms.service_id = :service_id
            AND m.dismissal_date IS NULL
            AND (s.target_gender = 'all' OR s.target_gender = m.gender_scope OR m.gender_scope = 'all')
            AND EXISTS (
                SELECT 1 FROM master_schedules sch
                 WHERE sch.master_id = m.id AND sch.is_working = 1
            )
          ORDER BY m.last_name COLLATE NOCASE, m.first_name COLLATE NOCASE",
        ['service_id' => $serviceId]
    );
}

/**
 * Группирует услуги по категориям для раскрывающегося списка.
 */
function groupServicesForSelect(array $services): array
{
    $grouped = [];
    foreach ($services as $service) {
        $grouped[$service['category_name']][] = $service;
    }

    return $grouped;
}

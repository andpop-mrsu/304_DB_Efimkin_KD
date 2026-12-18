<?php

declare(strict_types=1);

/**
 * Список выполненных услуг мастера, отсортированный по дате работы.
 */
function findMasterCompletedServices(int $masterId): array
{
    return dbFetchAll(
        'SELECT v.id            AS visit_id,
                v.visited_at,
                v.total_amount,
                s.name          AS service_name,
                vs.qty,
                vs.price,
                vs.duration_min,
                trim(c.last_name || \' \' || c.first_name) AS client_name
           FROM visit_services vs
           JOIN visits v ON v.id = vs.visit_id
           JOIN services s ON s.id = vs.service_id
           JOIN clients c ON c.id = v.client_id
          WHERE v.master_id = :master_id
          ORDER BY v.visited_at, s.name',
        ['master_id' => $masterId]
    );
}

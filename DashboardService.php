<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Retourne les KPI globaux du dashboard.
 */
function getDashboardKPIs(): array
{
    global $pdo;

    $sql = "
        SELECT
            /* tickets ouverts */
            SUM(CASE 
                WHEN t.status IN ('nouveau', 'encours', 'attente_client') 
                THEN 1 ELSE 0 
            END) AS open_count,

            /* tickets à valider */
            SUM(CASE 
                WHEN t.status = 'a_valider' 
                THEN 1 ELSE 0 
            END) AS to_validate_count,

            /* heures incluses contrat */
            (
                SELECT COALESCE(SUM(c.hours_included), 0)
                FROM contracts c
            ) AS included_hours,

            /* temps réellement consommé en minutes */
            (
                SELECT COALESCE(SUM(te.duration_minutes), 0)
                FROM time_entries te
            ) AS consumed_minutes

        FROM tickets t
    ";

    $stmt = $pdo->query($sql);
    $row = $stmt->fetch();

    $includedHours = isset($row['included_hours']) ? (float)$row['included_hours'] : 0.0;
    $consumedMinutes = isset($row['consumed_minutes']) ? (int)$row['consumed_minutes'] : 0;
    $consumedHours = $consumedMinutes / 60;
    $remainingHours = max(0, $includedHours - $consumedHours);

    return [
        'openCount'       => isset($row['open_count']) ? (int)$row['open_count'] : 0,
        'toValidateCount' => isset($row['to_validate_count']) ? (int)$row['to_validate_count'] : 0,
        'includedHours'   => $includedHours,
        'consumedHours'   => $consumedHours,
        'remainingHours'  => $remainingHours,
    ];
}

/**
 * Retourne les 3 tickets les plus récents pour le dashboard.
 */
function getRecentTickets(int $limit = 3): array
{
    global $pdo;

    $limit = max(1, $limit);

    $sql = "
        SELECT
            t.id,
            t.title,
            t.description,
            t.status,
            t.type,
            t.estimate_hours,
            t.created_at,
            p.title AS project_title,
            p.slug AS project_slug
        FROM tickets t
        JOIN projects p ON p.id = t.project_id
        ORDER BY t.created_at DESC, t.id DESC
        LIMIT $limit
    ";

    return $pdo->query($sql)->fetchAll();
}
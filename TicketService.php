<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function readTickets(): array
{
    global $pdo;
    $sql = "
        SELECT t.*,
              p.title AS project_title,
              p.slug  AS project_slug
        FROM tickets t
        JOIN projects p ON p.id = t.project_id
        ORDER BY t.id DESC
    ";
    return $pdo->query($sql)->fetchAll();
}

function addTimeEntry(array $data): void
{
    global $pdo;

    $stmt = $pdo->prepare("
        INSERT INTO time_entries (
            ticket_id,
            user_id,
            entry_date,
            duration_minutes,
            comment
        )
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $data['ticket_id'],
        $data['user_id'],
        $data['entry_date'],
        $data['duration_minutes'],
        $data['comment']
    ]);
}

function getTicketById(int $id): ?array
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            t.*,
            p.title AS project_title,
            p.slug AS project_slug,
            COALESCE(SUM(te.duration_minutes), 0) AS total_duration_minutes
        FROM tickets t
        JOIN projects p ON p.id = t.project_id
        LEFT JOIN time_entries te ON te.ticket_id = t.id
        WHERE t.id = ?
        GROUP BY t.id, p.title, p.slug
        LIMIT 1
    ");
    $stmt->execute([$id]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        return null;
    }

    $assignStmt = $pdo->prepare("
        SELECT u.id, u.name, u.role
        FROM ticket_assignees ta
        JOIN users u ON u.id = ta.user_id
        WHERE ta.ticket_id = ?
        ORDER BY u.name
    ");
    $assignStmt->execute([$id]);
    $assignees = $assignStmt->fetchAll();

    $ticket['assignees'] = array_map(
        fn(array $a): string => (string)$a['name'],
        $assignees
    );

    $timeStmt = $pdo->prepare("
        SELECT
            te.id,
            te.entry_date,
            te.duration_minutes,
            te.comment,
            u.name AS user_name
        FROM time_entries te
        JOIN users u ON u.id = te.user_id
        WHERE te.ticket_id = ?
        ORDER BY te.entry_date DESC, te.id DESC
    ");
    $timeStmt->execute([$id]);
    $timeEntries = $timeStmt->fetchAll();

    $ticket['time_entries'] = $timeEntries;
    $ticket['total_duration_hours'] = ((int)$ticket['total_duration_minutes']) / 60;

    return $ticket;
}

/**
 * Valide les données du formulaire de création/modification de ticket.
 *
 * @return array{0: array<string, mixed>, 1: array<string, string>}
 */
function validateTicket(array $input): array
{
    $values = [
        'title' => trim((string)($input['title'] ?? '')),
        'project' => trim((string)($input['project'] ?? '')),
        'priority' => trim((string)($input['priority'] ?? '')),
        'type' => trim((string)($input['type'] ?? 'inclus')),
        'status' => trim((string)($input['status'] ?? 'nouveau')),
        'estimate' => trim((string)($input['estimate'] ?? '')),
        'description' => trim((string)($input['description'] ?? '')),
        'assignees' => isset($input['assignees']) && is_array($input['assignees']) ? $input['assignees'] : [],
    ];

    $errors = [];

    if ($values['title'] === '') {
        $errors['title'] = 'Le titre est obligatoire.';
    } elseif (mb_strlen($values['title']) < 3) {
        $errors['title'] = 'Le titre doit contenir au moins 3 caractères.';
    }

    if ($values['description'] === '') {
        $errors['description'] = 'La description est obligatoire.';
    } elseif (mb_strlen($values['description']) < 10) {
        $errors['description'] = 'La description doit contenir au moins 10 caractères.';
    }

    if ($values['project'] === '') {
        $errors['project'] = 'Le projet est obligatoire.';
    }

    $allowedPriorities = ['', 'basse', 'moyenne', 'haute'];
    if (!in_array($values['priority'], $allowedPriorities, true)) {
        $errors['priority'] = 'La priorité sélectionnée est invalide.';
    }

    $allowedTypes = ['inclus', 'facturable'];
    if (!in_array($values['type'], $allowedTypes, true)) {
        $errors['type'] = 'Le type sélectionné est invalide.';
    }

    $allowedStatuses = ['nouveau', 'encours', 'attente_client', 'a_valider'];
    if (!in_array($values['status'], $allowedStatuses, true)) {
        $errors['status'] = 'Le statut sélectionné est invalide.';
    }

    if ($values['estimate'] !== '') {
        if (!is_numeric($values['estimate'])) {
            $errors['estimate'] = 'Le temps estimé doit être un nombre.';
        } elseif ((float)$values['estimate'] < 0) {
            $errors['estimate'] = 'Le temps estimé doit être positif.';
        }
    }

    if (empty($values['assignees'])) {
        $errors['assignees'] = 'Sélectionnez au moins un collaborateur.';
    } else {
        foreach ($values['assignees'] as $assigneeId) {
            if (!ctype_digit((string)$assigneeId)) {
                $errors['assignees'] = 'La liste des collaborateurs est invalide.';
                break;
            }
        }
    }

    return [$values, $errors];
}

/**
 * Crée un ticket et ses assignations.
 */
function createTicket(array $values): int
{
    global $pdo;

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("
            INSERT INTO tickets (
                project_id,
                title,
                description,
                status,
                priority,
                type,
                estimate_hours
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            (int)$values['project_id'],
            $values['title'],
            $values['description'],
            $values['status'],
            $values['priority'] !== '' ? $values['priority'] : null,
            $values['type'],
            $values['estimate'] !== '' ? (float)$values['estimate'] : null,
        ]);

        $ticketId = (int)$pdo->lastInsertId();

        if (!empty($values['assignees'])) {
            $assignStmt = $pdo->prepare("
                INSERT INTO ticket_assignees (ticket_id, user_id)
                VALUES (?, ?)
            ");

            foreach ($values['assignees'] as $userId) {
                $assignStmt->execute([$ticketId, (int)$userId]);
            }
        }

        $pdo->commit();
        return $ticketId;

    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function getAllowedTicketStatuses(): array
{
    return [
        'nouveau',
        'encours',
        'attente_client',
        'a_valider',
        'valide',
        'refuse',
        'termine',
    ];
}

function updateTicketStatus(int $ticketId, string $newStatus, int $changedBy, ?string $comment = null): bool
{
    global $pdo;

    $allowed = getAllowedTicketStatuses();
    if (!in_array($newStatus, $allowed, true)) {
        return false;
    }

    $stmt = $pdo->prepare("SELECT status FROM tickets WHERE id = ? LIMIT 1");
    $stmt->execute([$ticketId]);
    $current = $stmt->fetch();

    if (!$current) {
        return false;
    }

    $oldStatus = (string)$current['status'];

    if ($oldStatus === $newStatus) {
        return true;
    }

    $pdo->beginTransaction();

    try {
        $updateStmt = $pdo->prepare("
            UPDATE tickets
            SET status = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $updateStmt->execute([$newStatus, $ticketId]);

        $historyStmt = $pdo->prepare("
            INSERT INTO ticket_status_history (
                ticket_id,
                old_status,
                new_status,
                changed_by,
                comment
            )
            VALUES (?, ?, ?, ?, ?)
        ");
        $historyStmt->execute([
            $ticketId,
            $oldStatus,
            $newStatus,
            $changedBy,
            $comment !== '' ? $comment : null
        ]);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function getTicketStatusHistory(int $ticketId): array
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            h.id,
            h.old_status,
            h.new_status,
            h.comment,
            h.changed_at,
            u.name AS changed_by_name
        FROM ticket_status_history h
        JOIN users u ON u.id = h.changed_by
        WHERE h.ticket_id = ?
        ORDER BY h.changed_at DESC, h.id DESC
    ");
    $stmt->execute([$ticketId]);

    return $stmt->fetchAll();
}
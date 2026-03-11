<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Liste tous les projets avec client, contrat, équipe et temps consommé.
 */
function readProjects(): array
{
    global $pdo;

    $stmt = $pdo->query("
        SELECT
            p.id,
            p.client_id,
            p.slug,
            p.title,
            p.description,
            p.status,
            c.name AS client,
            COALESCE(ct.hours_included, 0) AS hours_included,
            COALESCE(ct.hourly_rate_extra, 0) AS hourly_rate_extra,
            ct.start_date,
            ct.end_date,
            COALESCE(SUM(te.duration_minutes), 0) / 60 AS hours_consumed
        FROM projects p
        JOIN clients c ON c.id = p.client_id
        LEFT JOIN contracts ct ON ct.project_id = p.id
        LEFT JOIN tickets t ON t.project_id = p.id
        LEFT JOIN time_entries te ON te.ticket_id = t.id
        GROUP BY
            p.id, p.client_id, p.slug, p.title, p.description, p.status,
            c.name, ct.hours_included, ct.hourly_rate_extra, ct.start_date, ct.end_date
        ORDER BY p.title ASC
    ");

    $projects = $stmt->fetchAll();

    foreach ($projects as &$project) {
        $project['hours_included'] = (float)$project['hours_included'];
        $project['hours_consumed'] = (float)$project['hours_consumed'];
        $project['hours_remaining'] = max(0, $project['hours_included'] - $project['hours_consumed']);
        $project['team'] = getProjectCollaborators((int)$project['id']);
    }
    unset($project);

    return $projects;
}

/**
 * Récupère un projet par ID.
 */
function getProjectById(int $id): ?array
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.client_id,
            p.slug,
            p.title,
            p.description,
            p.status,
            c.name AS client,
            COALESCE(ct.hours_included, 0) AS hours_included,
            COALESCE(ct.hourly_rate_extra, 0) AS hourly_rate_extra,
            ct.start_date,
            ct.end_date,
            COALESCE(SUM(te.duration_minutes), 0) / 60 AS hours_consumed
        FROM projects p
        JOIN clients c ON c.id = p.client_id
        LEFT JOIN contracts ct ON ct.project_id = p.id
        LEFT JOIN tickets t ON t.project_id = p.id
        LEFT JOIN time_entries te ON te.ticket_id = t.id
        WHERE p.id = ?
        GROUP BY
            p.id, p.client_id, p.slug, p.title, p.description, p.status,
            c.name, ct.hours_included, ct.hourly_rate_extra, ct.start_date, ct.end_date
        LIMIT 1
    ");
    $stmt->execute([$id]);
    $project = $stmt->fetch();

    if (!$project) {
        return null;
    }

    $project['hours_included'] = (float)$project['hours_included'];
    $project['hours_consumed'] = (float)$project['hours_consumed'];
    $project['hours_remaining'] = max(0, $project['hours_included'] - $project['hours_consumed']);
    $project['team'] = getProjectCollaborators((int)$project['id']);

    return $project;
}

/**
 * Récupère un projet par slug.
 */
function getProjectBySlug(string $slug): ?array
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.client_id,
            p.slug,
            p.title,
            p.description,
            p.status,
            c.name AS client,
            COALESCE(ct.hours_included, 0) AS hours_included,
            COALESCE(ct.hourly_rate_extra, 0) AS hourly_rate_extra,
            ct.start_date,
            ct.end_date
        FROM projects p
        JOIN clients c ON c.id = p.client_id
        LEFT JOIN contracts ct ON ct.project_id = p.id
        WHERE p.slug = ?
        LIMIT 1
    ");
    $stmt->execute([$slug]);
    $project = $stmt->fetch();

    if (!$project) {
        return null;
    }

    $project['team'] = getProjectCollaborators((int)$project['id']);

    return $project;
}

/**
 * Liste des clients.
 */
function getClients(): array
{
    global $pdo;

    $stmt = $pdo->query("
        SELECT id, name
        FROM clients
        ORDER BY name ASC
    ");

    return $stmt->fetchAll();
}

/**
 * Liste des collaborateurs assignables.
 */
function getProjectAssignableUsers(): array
{
    global $pdo;

    $stmt = $pdo->query("
        SELECT id, name, role
        FROM users
        WHERE role IN ('admin', 'collaborateur')
        ORDER BY name ASC
    ");

    return $stmt->fetchAll();
}

/**
 * Liste des noms des collaborateurs d'un projet.
 */
function getProjectCollaborators(int $projectId): array
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT u.name
        FROM project_collaborators pc
        JOIN users u ON u.id = pc.user_id
        WHERE pc.project_id = ?
        ORDER BY u.name ASC
    ");
    $stmt->execute([$projectId]);

    return array_map(
        fn(array $row): string => (string)$row['name'],
        $stmt->fetchAll()
    );
}

/**
 * Validation du formulaire projet.
 *
 * @return array{0: array<string,mixed>, 1: array<string,string>}
 */
function validateProject(array $post): array
{
    $values = [
        'title' => trim((string)($post['title'] ?? '')),
        'slug' => trim((string)($post['slug'] ?? '')),
        'client_id' => trim((string)($post['client_id'] ?? '')),
        'status' => trim((string)($post['status'] ?? 'actif')),
        'hours_included' => trim((string)($post['hours_included'] ?? '0')),
        'hourly_rate_extra' => trim((string)($post['hourly_rate_extra'] ?? '0')),
        'start_date' => trim((string)($post['start_date'] ?? '')),
        'end_date' => trim((string)($post['end_date'] ?? '')),
        'description' => trim((string)($post['description'] ?? '')),
        'team' => isset($post['team']) && is_array($post['team']) ? $post['team'] : [],
    ];

    $errors = [];

    if ($values['title'] === '') {
        $errors['title'] = "Le titre du projet est obligatoire.";
    }

    if ($values['slug'] === '') {
        $errors['slug'] = "Le slug du projet est obligatoire.";
    } elseif (!preg_match('/^[a-z0-9\-]+$/', $values['slug'])) {
        $errors['slug'] = "Le slug doit contenir uniquement des lettres minuscules, chiffres et tirets.";
    } elseif (getProjectBySlug($values['slug'])) {
        $errors['slug'] = "Ce slug est déjà utilisé.";
    }

    if ($values['client_id'] === '' || !ctype_digit($values['client_id'])) {
        $errors['client_id'] = "Veuillez sélectionner un client valide.";
    }

    if (!in_array($values['status'], ['actif', 'pause', 'termine'], true)) {
        $errors['status'] = "Veuillez choisir un statut valide.";
    }

    if (!is_numeric($values['hours_included']) || (float)$values['hours_included'] < 0) {
        $errors['hours_included'] = "Le nombre d'heures incluses doit être un nombre ≥ 0.";
    }

    if (!is_numeric($values['hourly_rate_extra']) || (float)$values['hourly_rate_extra'] < 0) {
        $errors['hourly_rate_extra'] = "Le taux horaire supplémentaire doit être un nombre ≥ 0.";
    }

    if ($values['start_date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['start_date'])) {
        $errors['start_date'] = "La date de début est invalide.";
    }

    if ($values['end_date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $values['end_date'])) {
        $errors['end_date'] = "La date de fin est invalide.";
    }

    if ($values['start_date'] !== '' && $values['end_date'] !== '' && $values['end_date'] < $values['start_date']) {
        $errors['end_date'] = "La date de fin doit être postérieure à la date de début.";
    }

    foreach ($values['team'] as $userId) {
        if (!ctype_digit((string)$userId)) {
            $errors['team'] = "La liste des collaborateurs est invalide.";
            break;
        }
    }

    return [$values, $errors];
}

/**
 * Création d'un projet + contrat + équipe.
 */
function createProject(array $values): int
{
    global $pdo;

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare("
            INSERT INTO projects (
                client_id,
                slug,
                title,
                description,
                status,
                created_at
            )
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            (int)$values['client_id'],
            $values['slug'],
            $values['title'],
            $values['description'] !== '' ? $values['description'] : null,
            $values['status'],
        ]);

        $projectId = (int)$pdo->lastInsertId();

        $contractStmt = $pdo->prepare("
            INSERT INTO contracts (
                project_id,
                hours_included,
                hourly_rate_extra,
                start_date,
                end_date,
                created_at
            )
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $contractStmt->execute([
            $projectId,
            (float)$values['hours_included'],
            (float)$values['hourly_rate_extra'],
            $values['start_date'] !== '' ? $values['start_date'] : null,
            $values['end_date'] !== '' ? $values['end_date'] : null,
        ]);

        if (!empty($values['team'])) {
            $teamStmt = $pdo->prepare("
                INSERT INTO project_collaborators (project_id, user_id)
                VALUES (?, ?)
            ");

            foreach ($values['team'] as $userId) {
                $teamStmt->execute([$projectId, (int)$userId]);
            }
        }

        $pdo->commit();
        return $projectId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
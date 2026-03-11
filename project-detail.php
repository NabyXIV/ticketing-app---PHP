<?php
declare(strict_types=1);

/**
 * LOGIQUE MÉTIER : Récupération et enrichissement des données du projet
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/ProjectService.php';
require_once __DIR__ . '/TicketService.php';
require_once __DIR__ . '/helpers.php';

if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}

$currentUser = $_SESSION['user'];
$currentRole = (string)($currentUser['role'] ?? '');

/* récupération de l'ID projet */
$projectId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/* lecture des projets */
$projects = readProjects();
$project = null;

foreach ($projects as $p) {
    if ((int)($p['id'] ?? 0) === $projectId) {
        $project = $p;
        break;
    }
}

/* initialisation */
$projectTickets = [];

/* enrichissement des données du projet */
if ($project) {
    $hoursIncluded = (float)($project['hours_included'] ?? 0);
    $hoursConsumed = (float)($project['hours_consumed'] ?? 0);

    $project['hours_remaining'] = max(0, $hoursIncluded - $hoursConsumed);

    if (($project['status'] ?? '') !== 'actif') {
        $project['badge_text'] = ucfirst((string)$project['status']);
        $project['badge_class'] = 'badge-info';
    } elseif ($project['hours_remaining'] < 5 && $project['hours_remaining'] > 0) {
        $project['badge_text'] = 'Peu d\'heures';
        $project['badge_class'] = 'badge-warn';
    } else {
        $project['badge_text'] = 'Contrat actif';
        $project['badge_class'] = 'badge-ok';
    }

    if (!isset($project['team']) || !is_array($project['team'])) {
        $project['team'] = [];
    }

    /* tickets liés au projet */
    $tickets = readTickets();

    $projectTickets = array_values(array_filter(
        $tickets,
        fn(array $t): bool => (string)($t['project_slug'] ?? '') === (string)($project['slug'] ?? '')
    ));

    usort(
        $projectTickets,
        fn(array $a, array $b): int => ((int)($b['id'] ?? 0)) <=> ((int)($a['id'] ?? 0))
    );
}

/* variables pour composants */
$activePage = 'projects';
$pageTitle = $project ? 'Projet — ' . (string)$project['title'] : 'Projet introuvable';
$pageSubtitle = $project
    ? ((string)($project['client'] ?? '—'))
    : "Vérifie l'ID dans l'URL";
?>

<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticketing — Détail projet</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body>
    <div class="app">

        <?php require __DIR__ . '/partials/sidebar.php'; ?>

        <div class="main">

            <?php require __DIR__ . '/partials/topbar.php'; ?>

            <main class="content">

                <?php if (!$project): ?>
                    <section class="card">
                        <p class="muted">Aucun projet correspondant à cet ID.</p>
                    </section>
                <?php else: ?>

                    <section class="detail-grid">

                        <article class="card">
                            <div class="detail-head">
                                <div class="badges">
                                    <span class="badge <?= e((string)$project['badge_class']) ?>">
                                        <?= e((string)$project['badge_text']) ?>
                                    </span>
                                </div>
                            </div>

                            <h2 class="card-title">Informations</h2>

                            <div class="detail-info">
                                <div class="info">
                                    <p class="info-label">Client</p>
                                    <p class="info-value"><?= e((string)($project['client'] ?? '—')) ?></p>
                                </div>

                                <div class="info">
                                    <p class="info-label">Heures incluses</p>
                                    <p class="info-value"><?= e(formatHours($project['hours_included'] ?? 0)) ?></p>
                                </div>

                                <div class="info">
                                    <p class="info-label">Consommées</p>
                                    <p class="info-value"><?= e(formatHours($project['hours_consumed'] ?? 0)) ?></p>
                                </div>

                                <div class="info">
                                    <p class="info-label">Restantes</p>
                                    <p class="info-value"><?= e(formatHours($project['hours_remaining'] ?? 0)) ?></p>
                                </div>
                            </div>

                            <?php if (!empty($project['description'])): ?>
                                <div class="divider"></div>
                                <h3>Description</h3>
                                <p class="detail-text"><?= e((string)$project['description']) ?></p>
                            <?php endif; ?>

                            <?php if (!empty($project['team'])): ?>
                                <div class="divider"></div>
                                <h3>Équipe</h3>
                                <div class="chips" aria-label="Collaborateurs du projet">
                                    <?php foreach ($project['team'] as $member): ?>
                                        <span class="chip"><?= e((string)$member) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="divider"></div>

                            <div class="project-links">
                                <a class="btn btn-ghost" href="projects.php">← Retour projets</a>

                                <?php if ($currentRole === 'admin'): ?>
                                    <a class="btn btn-primary" href="project-form.php?id=<?= e((string)$project['id']) ?>">
                                        Éditer
                                    </a>
                                <?php endif; ?>
                            </div>
                        </article>

                        <aside class="card">
                            <h2 class="card-title">Tickets du projet</h2>
                            <p class="muted" style="margin-top: 6px;">
                                <?= e((string)count($projectTickets)) ?> ticket(s)
                            </p>

                            <?php if (empty($projectTickets)): ?>
                                <p class="muted" style="margin-top: 10px;">Aucun ticket pour ce projet.</p>
                            <?php else: ?>
                                <ul class="ticket-list" style="list-style: none; margin-top: 12px; padding: 0;">
                                    <?php foreach (array_slice($projectTickets, 0, 5) as $t): ?>
                                        <li style="margin-bottom: 8px;">
                                            <a href="ticket-show.php?id=<?= e((string)($t['id'] ?? 0)) ?>" style="text-decoration: none; color: inherit;">
                                                <p class="strong">
                                                    #<?= e((string)($t['id'] ?? 0)) ?> — <?= e((string)($t['title'] ?? '')) ?>
                                                </p>
                                                <p class="muted" style="font-size: 0.9em; margin: 2px 0 0 0;">
                                                    <span class="badge badge-info">
                                                        <?= e(getStatusLabel((string)($t['status'] ?? ''))) ?>
                                                    </span>
                                                </p>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <?php if (count($projectTickets) > 5): ?>
                                    <p class="muted" style="margin-top: 12px; font-size: 0.9em;">
                                        +<?= e((string)(count($projectTickets) - 5)) ?> ticket(s) de plus.
                                        <a href="tickets.php?project=<?= e((string)$project['slug']) ?>">Voir tous</a>
                                    </p>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php if (in_array($currentRole, ['admin', 'collaborateur'], true)): ?>
                                <div class="divider"></div>

                                <a
                                    href="ticket-create.php?project=<?= e((string)$project['slug']) ?>"
                                    class="btn btn-primary"
                                    style="width: 100%; text-align: center;">
                                    + Créer un ticket
                                </a>
                            <?php endif; ?>
                        </aside>

                    </section>

                <?php endif; ?>

            </main>
        </div>
    </div>
</body>

</html>
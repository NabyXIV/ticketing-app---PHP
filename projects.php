<?php
declare(strict_types=1);

/**
 * LOGIQUE MÉTIER
 * ==============
 * Cette section reste dédiée au traitement des données.
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/ProjectService.php';
require_once __DIR__ . '/helpers.php';

if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}

$currentUser = $_SESSION['user'];
$currentRole = (string)($currentUser['role'] ?? '');

/*
|--------------------------------------------------------------------------
| Lecture des projets
|--------------------------------------------------------------------------
*/
$projects = readProjects();

/*
|--------------------------------------------------------------------------
| Enrichissement des données pour l'affichage
|--------------------------------------------------------------------------
*/
foreach ($projects as &$p) {
    $hoursIncluded = (float)($p['hours_included'] ?? 0);
    $hoursConsumed = (float)($p['hours_consumed'] ?? 0);

    $p['hours_remaining'] = max(0, $hoursIncluded - $hoursConsumed);

    if (($p['status'] ?? '') !== 'actif') {
        $p['badge_text'] = ucfirst((string)$p['status']);
        $p['badge_class'] = 'badge-info';
    } elseif ($p['hours_remaining'] < 5 && $p['hours_remaining'] > 0) {
        $p['badge_text'] = 'Peu d\'heures';
        $p['badge_class'] = 'badge-warn';
    } else {
        $p['badge_text'] = 'Contrat actif';
        $p['badge_class'] = 'badge-ok';
    }

    if (!isset($p['team']) || !is_array($p['team'])) {
        $p['team'] = [];
    }
}
unset($p);

/*
|--------------------------------------------------------------------------
| Variables pour les composants
|--------------------------------------------------------------------------
*/
$activePage = 'projects';
$pageTitle = 'Projets';
$pageSubtitle = 'Projets auxquels vous êtes assigné(e)';
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticketing — Projets</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body>
    <div class="app">
        <?php require __DIR__ . '/partials/sidebar.php'; ?>

        <div class="main">
            <?php require __DIR__ . '/partials/topbar.php'; ?>

            <main class="content">

                <?php if ($currentRole === 'admin'): ?>
                    <section class="card" aria-label="Création de projet">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title">Créer un nouveau projet</h2>
                                <p class="muted" style="margin: 6px 0 0 0;">
                                    Ajoute un projet, définis son contrat et assigne les collaborateurs concernés.
                                </p>
                            </div>
                        </div>

                        <div class="project-links" style="margin-top: 16px;">
                            <a class="btn btn-primary" href="project-form.php">+ Créer un projet</a>
                        </div>
                    </section>
                <?php endif; ?>

                <section class="projects-grid" aria-label="Liste des projets">
                    <?php if (!$projects): ?>
                        <article class="card project-card">
                            <div class="project-head">
                                <h2 class="project-title">Aucun projet</h2>
                            </div>
                            <p class="project-meta">Aucun projet disponible pour le moment.</p>

                            <?php if ($currentRole === 'admin'): ?>
                                <div class="project-links" style="margin-top: 16px;">
                                    <a class="btn btn-primary" href="project-form.php">Créer le premier projet</a>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php else: ?>
                        <?php foreach ($projects as $p): ?>
                            <article class="card project-card">
                                <div class="project-head">
                                    <h2 class="project-title"><?= e((string)($p['title'] ?? '')) ?></h2>
                                    <span class="badge <?= e((string)($p['badge_class'] ?? 'badge-info')) ?>">
                                        <?= e((string)($p['badge_text'] ?? '')) ?>
                                    </span>
                                </div>

                                <p class="project-meta">
                                    <span class="muted">Client :</span>
                                    <?= e((string)($p['client'] ?? '—')) ?>
                                </p>

                                <div class="project-stats">
                                    <div class="stat">
                                        <p class="stat-label">Heures incluses</p>
                                        <p class="stat-value"><?= e(formatHours($p['hours_included'] ?? 0)) ?></p>
                                    </div>
                                    <div class="stat">
                                        <p class="stat-label">Consommées</p>
                                        <p class="stat-value"><?= e(formatHours($p['hours_consumed'] ?? 0)) ?></p>
                                    </div>
                                    <div class="stat">
                                        <p class="stat-label">Restantes</p>
                                        <p class="stat-value"><?= e(formatHours($p['hours_remaining'] ?? 0)) ?></p>
                                    </div>
                                </div>

                                <div class="project-footer">
                                    <div class="chips" aria-label="Collaborateurs">
                                        <?php if (!empty($p['team'])): ?>
                                            <?php foreach ($p['team'] as $collaborator): ?>
                                                <span class="chip"><?= e((string)$collaborator) ?></span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="chip">Aucun collaborateur</span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="project-links">
                                        <a class="btn btn-ghost" href="project-detail.php?id=<?= e((string)($p['id'] ?? 0)) ?>">
                                            Voir détails
                                        </a>

                                        <?php if ($currentRole === 'admin'): ?>
                                            <a class="btn btn-ghost" href="project-form.php?id=<?= e((string)($p['id'] ?? 0)) ?>">
                                                Éditer
                                            </a>
                                        <?php endif; ?>

                                        <?php if (in_array($currentRole, ['admin', 'collaborateur'], true)): ?>
                                            <a class="btn btn-primary" href="ticket-create.php?project=<?= e((string)($p['slug'] ?? '')) ?>">
                                                Créer ticket
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>
</body>

</html>
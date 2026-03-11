<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/DashboardService.php';
require_once __DIR__ . '/helpers.php';

if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}

/* KPI depuis DashboardService */
$kpis = getDashboardKPIs();

$openCount = $kpis['openCount'];
$toValidateCount = $kpis['toValidateCount'];
$includedHours = $kpis['includedHours'];
$consumed = $kpis['consumedHours'];
$remaining = $kpis['remainingHours'];

$percent = $includedHours > 0
    ? round(($consumed / $includedHours) * 100)
    : 0;

/* tickets récents depuis DashboardService */
$recentTickets = getRecentTickets(3);

function labelProject(string $code): string
{
    return match ($code) {
        'intranet' => 'Intranet RH',
        'erp' => 'ERP Client',
        'vitrine' => 'Site vitrine',
        default => $code,
    };
}

function labelStatus(string $code): string
{
    return match ($code) {
        'nouveau' => 'Nouveau',
        'encours' => 'En cours',
        'attente' => 'En attente client',
        'attente_client' => 'En attente client',
        'a_valider' => 'À valider',
        'valide' => 'Validé',
        'refuse' => 'Refusé',
        'termine' => 'Terminé',
        default => $code,
    };
}

function badgeStatusClass(string $label): string
{
    return match ($label) {
        'En cours' => 'badge-info',
        'En attente client' => 'badge-warn',
        'À valider' => 'badge-warn',
        'Nouveau' => 'badge-info',
        'Validé' => 'badge-ok',
        'Terminé' => 'badge-ok',
        'Refusé' => 'badge-bill',
        default => 'badge-info',
    };
}

function badgeTypeClass(string $type): string
{
    return $type === 'facturable' ? 'badge-bill' : 'badge-ok';
}

$activePage = 'dashboard';
$pageTitle = 'Tableau de bord';
$pageSubtitle = 'Vue d’ensemble de l’activité';
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticketing — Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body>
    <div class="app">
        <?php require __DIR__ . '/partials/sidebar.php'; ?>

        <div class="main">
            <?php require __DIR__ . '/partials/topbar.php'; ?>

            <main class="content">
                <section class="kpi-grid" aria-label="Indicateurs clés">
                    <article class="card kpi">
                        <p class="kpi-label">Tickets ouverts</p>
                        <p class="kpi-value"><?= e((string) $openCount) ?></p>
                        <p class="kpi-help">Nouveau / En cours / En attente</p>
                    </article>

                    <article class="card kpi">
                        <p class="kpi-label">En attente client</p>
                        <p class="kpi-value"><?= e((string) $toValidateCount) ?></p>
                        <p class="kpi-help">À valider</p>
                    </article>

                    <article class="card kpi">
                        <p class="kpi-label">Heures incluses</p>
                        <p class="kpi-value"><?= e((string) $includedHours) ?>h</p>
                        <p class="kpi-help">Démo (global)</p>
                    </article>

                    <article class="card kpi">
                        <p class="kpi-label">Consommées / restantes</p>
                        <p class="kpi-value"><?= e(formatHours($consumed)) ?> / <?= e(formatHours($remaining)) ?></p>
                        <p class="kpi-help"><?= e((string) $percent) ?>% consommé</p>
                    </article>
                </section>

                <section class="card" aria-label="Tickets récents">
                    <div class="card-header">
                        <h2 class="card-title">Tickets récents</h2>
                        <a class="link" href="tickets.php">Voir tous</a>
                    </div>

                    <div class="table">
                        <div class="table-row table-head">
                            <div>Ticket</div>
                            <div>Projet</div>
                            <div>Statut</div>
                            <div>Type</div>
                            <div>Temps</div>
                            <div></div>
                        </div>

                        <?php if (!$recentTickets): ?>
                            <div class="table-row">
                                <div>
                                    <p class="strong">Aucun ticket</p>
                                    <p class="muted">Crée un ticket pour démarrer</p>
                                </div>
                                <div>—</div>
                                <div>—</div>
                                <div>—</div>
                                <div>—</div>
                                <div><a class="btn btn-ghost" href="ticket-create.php">Créer</a></div>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentTickets as $t): ?>
                                <?php
                                $id = (int) ($t['id'] ?? 0);
                                $title = (string) ($t['title'] ?? '');
                                $desc = (string) ($t['description'] ?? '');
                                $project = (string) ($t['project_title'] ?? '');
                                $statusLabel = labelStatus((string) ($t['status'] ?? ''));
                                $type = (string) ($t['type'] ?? 'inclus');
                                $estimate = $t['estimate_hours'] ?? null;
                                ?>
                                <div class="table-row">
                                    <div>
                                        <p class="strong">#<?= e((string) $id) ?> — <?= e($title) ?></p>
                                        <p class="muted">
                                            <?= e(mb_substr($desc, 0, 60)) ?>        <?= mb_strlen($desc) > 60 ? '…' : '' ?></p>
                                    </div>
                                    <div><?= e($project) ?></div>
                                    <div><span
                                            class="badge <?= e(badgeStatusClass($statusLabel)) ?>"><?= e($statusLabel) ?></span>
                                    </div>
                                    <div><span
                                            class="badge <?= e(badgeTypeClass($type)) ?>"><?= e($type === 'facturable' ? 'Facturable' : 'Inclus') ?></span>
                                    </div>
                                    <div><?= e(formatHours($estimate)) ?></div>
                                    <div><a class="btn btn-ghost" href="ticket-show.php?id=<?= e((string) $id) ?>">Détail</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>

</html>
<?php
declare(strict_types=1);

/**
 * LOGIQUE MÉTIER : récupération et préparation des tickets
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/TicketService.php';
require_once __DIR__ . '/helpers.php';

if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}

$currentUser = $_SESSION['user'];
$currentRole = (string)($currentUser['role'] ?? '');

/* récupération des tickets */
$tickets = readTickets();

/* enrichissement des données pour affichage */
foreach ($tickets as &$t) {

    /* date formatée */
    if (!empty($t['created_at'])) {
        $t['created_at_formatted'] = date('d/m/Y', strtotime($t['created_at']));
    } else {
        $t['created_at_formatted'] = '—';
    }

    /* sécurité assignés */
    if (!isset($t['assignees']) || !is_array($t['assignees'])) {
        $t['assignees'] = [];
    }
}
unset($t);

/* variables pour composants */
$activePage = 'tickets';
$pageTitle = 'Tickets';
$pageSubtitle = 'Liste de tous les tickets';
?>

<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticketing — Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body>
    <div class="app">

        <?php require __DIR__ . '/partials/sidebar.php'; ?>

        <div class="main">

            <?php require __DIR__ . '/partials/topbar.php'; ?>

            <main class="content">

                <section class="card" aria-label="Liste des tickets">

                    <div class="card-header">
                        <h2 class="card-title">Tous les tickets</h2>
                        <p class="muted" style="margin:0;">
                            <?= e((string)count($tickets)) ?> ticket(s)
                        </p>
                    </div>

                    <div class="table tickets-table">

                        <div class="table-row table-head">
                            <div>Ticket</div>
                            <div>Projet</div>
                            <div>Priorité</div>
                            <div>Statut</div>
                            <div>Type</div>
                            <div>Date</div>
                            <div>Assigné</div>
                        </div>

                        <?php if (!$tickets): ?>

                            <div class="table-row">
                                <div>
                                    <p class="strong">Aucun ticket</p>
                                    <p class="muted">Crée ton premier ticket.</p>
                                </div>
                                <div>—</div>
                                <div>—</div>
                                <div>—</div>
                                <div>—</div>
                                <div>—</div>
                                <div>—</div>
                            </div>

                        <?php else: ?>

                            <?php foreach ($tickets as $t): ?>

                                <div class="table-row" data-type="<?= e((string)$t['type']) ?>">

                                    <div>
                                        <p class="strong">
                                            <a href="ticket-show.php?id=<?= e((string)$t['id']) ?>" style="text-decoration:none;color:inherit;">
                                                #<?= e((string)$t['id']) ?> — <?= e((string)$t['title']) ?>
                                            </a>
                                        </p>

                                        <p class="muted">
                                            <?= e(mb_substr((string)$t['description'], 0, 60)) ?>
                                            <?= mb_strlen((string)$t['description']) > 60 ? '…' : '' ?>
                                        </p>
                                    </div>

                                    <div>
                                        <?= e((string)($t['project_title'] ?? '—')) ?>
                                    </div>

                                    <div>
                                        <span class="badge badge-info">
                                            <?= e((string)($t['priority'] ?? '—')) ?>
                                        </span>
                                    </div>

                                    <div>
                                        <span class="badge badge-warn">
                                            <?= e((string)($t['status'] ?? '—')) ?>
                                        </span>
                                    </div>

                                    <div>
                                        <span class="badge badge-ok">
                                            <?= e((string)($t['type'] ?? '—')) ?>
                                        </span>
                                    </div>

                                    <div>
                                        <?= e((string)$t['created_at_formatted']) ?>
                                    </div>

                                    <div>
                                        <?= e(!empty($t['assignees']) ? implode(', ', $t['assignees']) : '—') ?>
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
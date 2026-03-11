<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/TicketService.php';
require_once __DIR__ . '/helpers.php';

if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}

$currentUser = $_SESSION['user'];
$currentRole = (string)($currentUser['role'] ?? '');

$ticketId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/* ajout d'une entrée de temps */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['time_entry'])) {
    $entryDate = (string)($_POST['entry_date'] ?? date('Y-m-d'));
    $duration = (float)($_POST['duration_hours'] ?? 0);
    $comment = trim((string)($_POST['comment'] ?? ''));

    if ($duration > 0) {
        $minutes = (int)round($duration * 60);

        addTimeEntry([
            'ticket_id' => $ticketId,
            'user_id' => (int)$currentUser['id'],
            'entry_date' => $entryDate,
            'duration_minutes' => $minutes,
            'comment' => $comment,
        ]);

        header('Location: ticket-show.php?id=' . $ticketId);
        exit;
    }
}

/* changement de statut */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status_update'])) {
    $newStatus = trim((string)($_POST['new_status'] ?? ''));
    $statusComment = trim((string)($_POST['status_comment'] ?? ''));

    if (in_array($currentRole, ['admin', 'collaborateur'], true)) {
        updateTicketStatus(
            $ticketId,
            $newStatus,
            (int)$currentUser['id'],
            $statusComment
        );

        header('Location: ticket-show.php?id=' . $ticketId);
        exit;
    }
}

/* récupération du ticket */
$ticket = getTicketById($ticketId);
$statusHistory = $ticket ? getTicketStatusHistory($ticketId) : [];

/* enrichissement des données */
if ($ticket) {
    $ticket['status_label'] = getStatusLabel((string)($ticket['status'] ?? ''));
    $ticket['status_badge_class'] = getStatusBadgeClass((string)($ticket['status'] ?? ''));

    $ticket['type_label'] = getTypeLabel((string)($ticket['type'] ?? ''));
    $ticket['type_badge_class'] = getTypeBadgeClass((string)($ticket['type'] ?? ''));

    $ticket['priority_label'] = getPriorityLabel($ticket['priority'] ?? '');
    $ticket['priority_badge_class'] = getPriorityBadgeClass($ticket['priority'] ?? '');

    $ticket['estimate_formatted'] = formatHours($ticket['estimate_hours'] ?? null);

    $ticket['total_duration_formatted'] = formatMinutesToHoursMinutes(
        isset($ticket['total_duration_minutes']) ? (int)$ticket['total_duration_minutes'] : 0
    );

    if (!empty($ticket['created_at'])) {
        $ticket['created_at_formatted'] = date('d/m/Y', strtotime((string)$ticket['created_at']));
    } else {
        $ticket['created_at_formatted'] = '—';
    }

    if (!isset($ticket['assignees']) || !is_array($ticket['assignees'])) {
        $ticket['assignees'] = [];
    }

    if (!isset($ticket['time_entries']) || !is_array($ticket['time_entries'])) {
        $ticket['time_entries'] = [];
    }
}

if (!is_array($statusHistory)) {
    $statusHistory = [];
}

$activePage = 'tickets';
$pageTitle = $ticket ? "Ticket #{$ticket['id']}" : 'Ticket introuvable';
$pageSubtitle = $ticket ? (string)($ticket['project_title'] ?? '—') : "Vérifie l'ID dans l'URL";
?>

<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ticketing — Détail ticket</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="app">

    <?php require __DIR__ . '/partials/sidebar.php'; ?>

    <div class="main">

        <?php require __DIR__ . '/partials/topbar.php'; ?>

        <main class="content">

            <?php if (!$ticket): ?>

                <section class="card">
                    <p class="muted">Aucun ticket correspondant à cet ID.</p>
                </section>

            <?php else: ?>

                <section class="detail-grid">

                    <article class="card">

                        <div class="detail-head">
                            <div class="badges">
                                <span class="badge <?= e($ticket['status_badge_class']) ?>">
                                    <?= e($ticket['status_label']) ?>
                                </span>

                                <span class="badge <?= e($ticket['type_badge_class']) ?>">
                                    <?= e($ticket['type_label']) ?>
                                </span>

                                <span class="badge <?= e($ticket['priority_badge_class']) ?>">
                                    Priorité : <?= e($ticket['priority_label']) ?>
                                </span>
                            </div>
                        </div>

                        <h2 class="card-title">Description</h2>

                        <p class="detail-text">
                            <?= e((string)($ticket['description'] ?? '')) ?>
                        </p>

                        <div class="detail-info">
                            <div class="info">
                                <p class="info-label">Projet</p>
                                <p class="info-value"><?= e((string)($ticket['project_title'] ?? '—')) ?></p>
                            </div>

                            <div class="info">
                                <p class="info-label">Créé le</p>
                                <p class="info-value"><?= e($ticket['created_at_formatted']) ?></p>
                            </div>

                            <div class="info">
                                <p class="info-label">Temps estimé</p>
                                <p class="info-value"><?= e($ticket['estimate_formatted']) ?></p>
                            </div>

                            <div class="info">
                                <p class="info-label">Temps réel</p>
                                <p class="info-value"><?= e($ticket['total_duration_formatted']) ?></p>
                            </div>
                        </div>

                        <?php if ($ticket['assignees']): ?>
                            <div class="divider"></div>

                            <h3>Collaborateurs</h3>

                            <div class="chips">
                                <?php foreach ($ticket['assignees'] as $a): ?>
                                    <span class="chip"><?= e((string)$a) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                    </article>

                    <aside class="card">

                        <h2 class="card-title">Cycle de vie</h2>

                        <?php if (empty($statusHistory)): ?>
                            <ol class="timeline">
                                <li class="timeline-item current">
                                    <p class="timeline-title"><?= e($ticket['status_label']) ?></p>
                                    <p class="timeline-meta"><?= e($ticket['created_at_formatted']) ?></p>
                                </li>
                            </ol>
                        <?php else: ?>
                            <ol class="timeline">
                                <li class="timeline-item done">
                                    <p class="timeline-title">Création du ticket</p>
                                    <p class="timeline-meta"><?= e($ticket['created_at_formatted']) ?></p>
                                </li>

                                <?php foreach ($statusHistory as $history): ?>
                                    <li class="timeline-item current">
                                        <p class="timeline-title">
                                            <?= e(getStatusLabel((string)($history['new_status'] ?? ''))) ?>
                                        </p>
                                        <p class="timeline-meta">
                                            <?= e(!empty($history['changed_at']) ? date('d/m/Y H:i', strtotime((string)$history['changed_at'])) : '—') ?>
                                            — par <?= e((string)($history['changed_by_name'] ?? '—')) ?>
                                        </p>

                                        <?php if (!empty($history['comment'])): ?>
                                            <p class="muted" style="margin-top:6px;">
                                                <?= e((string)$history['comment']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        <?php endif; ?>

                        <?php if (in_array($currentRole, ['admin', 'collaborateur'], true)): ?>
                            <div class="divider"></div>

                            <h3>Changer le statut</h3>

                            <form method="POST" class="form">
                                <input type="hidden" name="status_update" value="1">

                                <div class="field">
                                    <label for="new_status">Nouveau statut</label>
                                    <select id="new_status" name="new_status" required>
                                        <?php foreach (getAllowedTicketStatuses() as $status): ?>
                                            <option value="<?= e($status) ?>" <?= (($ticket['status'] ?? '') === $status) ? 'selected' : '' ?>>
                                                <?= e(getStatusLabel($status)) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="field" style="margin-top:12px;">
                                    <label for="status_comment">Commentaire</label>
                                    <textarea
                                        id="status_comment"
                                        name="status_comment"
                                        rows="3"
                                        placeholder="Ex : ticket en attente du retour client..."></textarea>
                                </div>

                                <div style="margin-top:12px;">
                                    <button class="btn btn-primary" type="submit">Mettre à jour</button>
                                </div>
                            </form>
                        <?php endif; ?>

                    </aside>

                </section>

                <section class="card">

                    <div class="card-header">
                        <h2 class="card-title">Temps passé</h2>
                        <p class="muted">
                            Total : <strong><?= e($ticket['total_duration_formatted']) ?></strong>
                        </p>
                    </div>

                    <div class="table time-table">

                        <div class="table-row table-head">
                            <div>Date</div>
                            <div>Durée</div>
                            <div>Commentaire</div>
                            <div>Collaborateur</div>
                        </div>

                        <?php if (empty($ticket['time_entries'])): ?>

                            <div class="table-row">
                                <div>—</div>
                                <div>—</div>
                                <div>Aucune entrée de temps enregistrée</div>
                                <div>—</div>
                            </div>

                        <?php else: ?>

                            <?php foreach ($ticket['time_entries'] as $entry): ?>

                                <div class="table-row">
                                    <div>
                                        <?= e(!empty($entry['entry_date']) ? date('d/m/Y', strtotime((string)$entry['entry_date'])) : '—') ?>
                                    </div>

                                    <div>
                                        <?= e(formatMinutesToHoursMinutes((int)($entry['duration_minutes'] ?? 0))) ?>
                                    </div>

                                    <div>
                                        <?= e((string)($entry['comment'] ?? '—')) ?>
                                    </div>

                                    <div>
                                        <?= e((string)($entry['user_name'] ?? '—')) ?>
                                    </div>
                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                    <div class="divider"></div>

                    <h3>Ajouter une entrée de temps</h3>

                    <form class="time-form" method="POST">
                        <input type="hidden" name="time_entry" value="1">

                        <div class="field">
                            <label for="entry_date">Date</label>
                            <input
                                id="entry_date"
                                type="date"
                                name="entry_date"
                                value="<?= date('Y-m-d') ?>"
                                required>
                        </div>

                        <div class="field">
                            <label for="duration_hours">Durée (heures)</label>
                            <input
                                id="duration_hours"
                                type="number"
                                step="0.25"
                                min="0.25"
                                name="duration_hours"
                                placeholder="Ex : 1.5"
                                required>
                        </div>

                        <div class="field time-comment">
                            <label for="comment">Commentaire</label>
                            <input
                                id="comment"
                                type="text"
                                name="comment"
                                placeholder="Ex : correction bug, tests...">
                        </div>

                        <button class="btn btn-primary" type="submit">
                            Ajouter
                        </button>
                    </form>

                </section>

            <?php endif; ?>

        </main>

    </div>
</div>

</body>
</html>
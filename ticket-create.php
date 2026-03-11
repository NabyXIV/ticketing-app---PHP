<?php
declare(strict_types=1);

/**
 * LOGIQUE MÉTIER : Traitement du formulaire + affichage du formulaire
 */

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/TicketService.php';
require_once __DIR__ . '/ProjectService.php';
require_once __DIR__ . '/UserService.php';
require_once __DIR__ . '/helpers.php';

if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}

$currentUser = $_SESSION['user'];
$currentRole = (string)($currentUser['role'] ?? '');

/* seuls admin et collaborateur peuvent créer un ticket */
if (!in_array($currentRole, ['admin', 'collaborateur'], true)) {
    header('Location: tickets.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| Valeurs par défaut du formulaire
|--------------------------------------------------------------------------
*/
$errors = [];
$values = [
    'title' => '',
    'project' => (string)($_GET['project'] ?? ''), // slug projet prérempli si présent
    'priority' => '',
    'type' => 'inclus',
    'status' => 'nouveau',
    'estimate' => '',
    'description' => '',
    'assignees' => [],
];

/*
|--------------------------------------------------------------------------
| Soumission du formulaire
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$values, $errors] = validateTicket($_POST);

    if (empty($errors)) {
        $project = getProjectBySlug($values['project']);

        if (!$project) {
            $errors['project'] = 'Le projet sélectionné est invalide.';
        } else {
            $values['project_id'] = (int)$project['id'];

            $newTicketId = createTicket($values);

            header('Location: ticket-show.php?id=' . $newTicketId);
            exit;
        }
    }
}

/*
|--------------------------------------------------------------------------
| Données nécessaires au formulaire
|--------------------------------------------------------------------------
*/
$projects = readProjects();
$collaborators = getCollaborators();

/*
|--------------------------------------------------------------------------
| Variables pour composants
|--------------------------------------------------------------------------
*/
$activePage = 'ticket-create';
$pageTitle = 'Créer un ticket';
$pageSubtitle = 'Remplissez le formulaire ci-dessous';
?>

<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticketing — Créer un ticket</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body>
    <div class="app">

        <?php require __DIR__ . '/partials/sidebar.php'; ?>

        <div class="main">

            <?php require __DIR__ . '/partials/topbar.php'; ?>

            <main class="content">
                <section class="card form-card">
                    <form action="ticket-create.php" method="POST" novalidate>
                        
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-error" role="alert">
                                <p><strong>Veuillez corriger les erreurs suivantes :</strong></p>
                                <ul style="margin: 8px 0 0; padding-left: 20px;">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?= e((string)$error) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <!-- GROUPE 1 : Informations générales -->
                        <div class="form-group">
                            <h2 class="form-group-title">Informations générales</h2>

                            <div class="field">
                                <label for="title">Titre du ticket *</label>
                                <input
                                    id="title"
                                    type="text"
                                    name="title"
                                    placeholder="Ex: Correction header responsive"
                                    value="<?= e($values['title']) ?>"
                                    required
                                />
                                <?php if (isset($errors['title'])): ?>
                                    <p class="field-error"><?= e((string)$errors['title']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="field">
                                <label for="description">Description détaillée *</label>
                                <textarea
                                    id="description"
                                    name="description"
                                    rows="5"
                                    placeholder="Décris le problème ou la demande en détail (minimum 10 caractères)..."
                                    required
                                ><?= e($values['description']) ?></textarea>
                                <?php if (isset($errors['description'])): ?>
                                    <p class="field-error"><?= e((string)$errors['description']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- GROUPE 2 : Classification -->
                        <div class="form-group">
                            <h2 class="form-group-title">Classification</h2>

                            <div class="form-row">
                                <div class="field">
                                    <label for="project">Projet *</label>
                                    <select id="project" name="project" required>
                                        <option value="">— Sélectionner un projet —</option>
                                        <?php foreach ($projects as $p): ?>
                                            <option
                                                value="<?= e((string)$p['slug']) ?>"
                                                <?= $values['project'] === (string)$p['slug'] ? 'selected' : '' ?>
                                            >
                                                <?= e((string)$p['title']) ?> (<?= e((string)($p['client'] ?? '—')) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (isset($errors['project'])): ?>
                                        <p class="field-error"><?= e((string)$errors['project']) ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="field">
                                    <label for="priority">Priorité</label>
                                    <select id="priority" name="priority">
                                        <option value="">— Triage —</option>
                                        <option value="basse" <?= $values['priority'] === 'basse' ? 'selected' : '' ?>>Basse</option>
                                        <option value="moyenne" <?= $values['priority'] === 'moyenne' ? 'selected' : '' ?>>Moyenne</option>
                                        <option value="haute" <?= $values['priority'] === 'haute' ? 'selected' : '' ?>>Haute</option>
                                    </select>
                                    <?php if (isset($errors['priority'])): ?>
                                        <p class="field-error"><?= e((string)$errors['priority']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="field">
                                    <label for="type">Type *</label>
                                    <select id="type" name="type" required>
                                        <option value="inclus" <?= $values['type'] === 'inclus' ? 'selected' : '' ?>>Inclus</option>
                                        <option value="facturable" <?= $values['type'] === 'facturable' ? 'selected' : '' ?>>Facturable</option>
                                    </select>
                                    <?php if (isset($errors['type'])): ?>
                                        <p class="field-error"><?= e((string)$errors['type']) ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="field">
                                    <label for="status">Statut *</label>
                                    <select id="status" name="status" required>
                                        <option value="nouveau" <?= $values['status'] === 'nouveau' ? 'selected' : '' ?>>Nouveau</option>
                                        <option value="encours" <?= $values['status'] === 'encours' ? 'selected' : '' ?>>En cours</option>
                                        <option value="attente_client" <?= $values['status'] === 'attente_client' ? 'selected' : '' ?>>En attente client</option>
                                        <option value="a_valider" <?= $values['status'] === 'a_valider' ? 'selected' : '' ?>>À valider</option>
                                    </select>
                                    <?php if (isset($errors['status'])): ?>
                                        <p class="field-error"><?= e((string)$errors['status']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- GROUPE 3 : Assignation et estimation -->
                        <div class="form-group">
                            <h2 class="form-group-title">Assignation et temps</h2>

                            <div class="field">
                                <label for="assignees">Collaborateurs assignés *</label>
                                <select id="assignees" name="assignees[]" multiple required size="5">
                                    <?php foreach ($collaborators as $c): ?>
                                        <option
                                            value="<?= e((string)$c['id']) ?>"
                                            <?= in_array((string)$c['id'], array_map('strval', $values['assignees']), true) ? 'selected' : '' ?>
                                        >
                                            <?= e((string)$c['name']) ?> (<?= e((string)$c['role']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="field-hint">Tiens CTRL (ou CMD) pour en sélectionner plusieurs.</p>
                                <?php if (isset($errors['assignees'])): ?>
                                    <p class="field-error"><?= e((string)$errors['assignees']) ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="field">
                                <label for="estimate">Temps estimé (heures)</label>
                                <input
                                    id="estimate"
                                    type="number"
                                    name="estimate"
                                    min="0"
                                    step="0.25"
                                    placeholder="Ex: 1.5"
                                    value="<?= e($values['estimate']) ?>"
                                />
                                <p class="field-hint">Optionnel. Format décimal (ex: 1.5 pour 1h30).</p>
                                <?php if (isset($errors['estimate'])): ?>
                                    <p class="field-error"><?= e((string)$errors['estimate']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-actions">
                            <a href="tickets.php" class="btn btn-ghost">Annuler</a>
                            <button type="submit" class="btn btn-primary">Créer le ticket</button>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>
</body>

</html>
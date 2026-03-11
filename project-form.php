<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/ProjectService.php';
require_once __DIR__ . '/helpers.php';

if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}

$currentUser = $_SESSION['user'];
$currentRole = (string)($currentUser['role'] ?? '');

/* seuls les admins peuvent créer un projet */
if ($currentRole !== 'admin') {
    header('Location: projects.php');
    exit;
}

$errors = [];
$values = [
    'title' => '',
    'slug' => '',
    'client_id' => '',
    'status' => 'actif',
    'hours_included' => '',
    'hourly_rate_extra' => '',
    'start_date' => '',
    'end_date' => '',
    'description' => '',
    'team' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$values, $errors] = validateProject($_POST);

    if (empty($errors)) {
        $projectId = createProject($values);
        header('Location: project-detail.php?id=' . $projectId);
        exit;
    }
}

$clients = getClients();
$assignableUsers = getProjectAssignableUsers();

$activePage = 'projects';
$pageTitle = 'Créer un projet';
$pageSubtitle = 'Création d’un nouveau projet';
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticketing — Créer un projet</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body>
    <div class="app">

        <?php require __DIR__ . '/partials/sidebar.php'; ?>

        <div class="main">

            <?php require __DIR__ . '/partials/topbar.php'; ?>

            <main class="content">
                <form class="card form-card" action="project-form.php" method="post" aria-label="Formulaire projet">
                    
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

                    <div class="form-group">
                        <h2 class="form-group-title">Informations générales</h2>

                        <div class="form-row">
                            <div class="field">
                                <label for="title">Nom du projet *</label>
                                <input
                                    id="title"
                                    name="title"
                                    value="<?= e((string)$values['title']) ?>"
                                    placeholder="Ex : ERP Client" />
                                <?php if (isset($errors['title'])): ?>
                                    <div class="error-text"><?= e((string)$errors['title']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="field">
                                <label for="slug">Slug *</label>
                                <input
                                    id="slug"
                                    name="slug"
                                    value="<?= e((string)$values['slug']) ?>"
                                    placeholder="Ex : erp-client" />
                                <p class="help">URL-friendly : minuscules, chiffres, tirets.</p>
                                <?php if (isset($errors['slug'])): ?>
                                    <div class="error-text"><?= e((string)$errors['slug']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="field">
                                <label for="client_id">Client *</label>
                                <select id="client_id" name="client_id">
                                    <option value="">— Sélectionner un client —</option>
                                    <?php foreach ($clients as $client): ?>
                                        <option
                                            value="<?= e((string)$client['id']) ?>"
                                            <?= ((string)$values['client_id'] === (string)$client['id']) ? 'selected' : '' ?>>
                                            <?= e((string)$client['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['client_id'])): ?>
                                    <div class="error-text"><?= e((string)$errors['client_id']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="field">
                                <label for="status">Statut *</label>
                                <select id="status" name="status">
                                    <option value="actif" <?= $values['status'] === 'actif' ? 'selected' : '' ?>>Actif</option>
                                    <option value="pause" <?= $values['status'] === 'pause' ? 'selected' : '' ?>>En pause</option>
                                    <option value="termine" <?= $values['status'] === 'termine' ? 'selected' : '' ?>>Terminé</option>
                                </select>
                                <?php if (isset($errors['status'])): ?>
                                    <div class="error-text"><?= e((string)$errors['status']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="field full">
                            <label for="description">Description</label>
                            <textarea
                                id="description"
                                name="description"
                                rows="5"
                                placeholder="Contexte, objectifs, périmètre..."><?= e((string)$values['description']) ?></textarea>
                        </div>
                    </div>

                    <div class="form-group">
                        <h2 class="form-group-title">Contrat</h2>

                        <div class="form-row">
                            <div class="field">
                                <label for="hours_included">Heures incluses *</label>
                                <input
                                    id="hours_included"
                                    name="hours_included"
                                    type="number"
                                    min="0"
                                    step="0.5"
                                    value="<?= e((string)$values['hours_included']) ?>"
                                    placeholder="Ex : 50" />
                                <?php if (isset($errors['hours_included'])): ?>
                                    <div class="error-text"><?= e((string)$errors['hours_included']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="field">
                                <label for="hourly_rate_extra">Taux horaire supplémentaire *</label>
                                <input
                                    id="hourly_rate_extra"
                                    name="hourly_rate_extra"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    value="<?= e((string)$values['hourly_rate_extra']) ?>"
                                    placeholder="Ex : 80" />
                                <?php if (isset($errors['hourly_rate_extra'])): ?>
                                    <div class="error-text"><?= e((string)$errors['hourly_rate_extra']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="field">
                                <label for="start_date">Date de début</label>
                                <input
                                    id="start_date"
                                    name="start_date"
                                    type="date"
                                    value="<?= e((string)$values['start_date']) ?>" />
                                <?php if (isset($errors['start_date'])): ?>
                                    <div class="error-text"><?= e((string)$errors['start_date']) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="field">
                                <label for="end_date">Date de fin</label>
                                <input
                                    id="end_date"
                                    name="end_date"
                                    type="date"
                                    value="<?= e((string)$values['end_date']) ?>" />
                                <?php if (isset($errors['end_date'])): ?>
                                    <div class="error-text"><?= e((string)$errors['end_date']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <h2 class="form-group-title">Équipe</h2>

                        <div class="field">
                            <label for="team">Collaborateurs assignés</label>
                            <select id="team" name="team[]" multiple size="5">
                                <?php foreach ($assignableUsers as $user): ?>
                                    <option
                                        value="<?= e((string)$user['id']) ?>"
                                        <?= in_array((string)$user['id'], array_map('strval', $values['team']), true) ? 'selected' : '' ?>>
                                        <?= e((string)$user['name']) ?> (<?= e((string)$user['role']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="help">Maintiens CTRL (ou CMD) pour plusieurs sélections.</p>
                            <?php if (isset($errors['team'])): ?>
                                <div class="error-text"><?= e((string)$errors['team']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a class="btn btn-ghost" href="projects.php">Annuler</a>
                        <button class="btn btn-primary" type="submit">Créer le projet</button>
                    </div>
                </form>
            </main>
        </div>
    </div>
</body>

</html>
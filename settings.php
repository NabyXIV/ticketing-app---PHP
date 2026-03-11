<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/UserService.php';
require_once __DIR__ . '/helpers.php';

if (!isset($_SESSION['user'])) {
    header('Location: auth.php');
    exit;
}

$currentUser = $_SESSION['user'];
$currentUserId = (int)($currentUser['id'] ?? 0);

$user = getUserById($currentUserId);

if (!$user) {
    header('Location: auth.php');
    exit;
}

$errors = [];
$success = '';

$form = [
    'name' => (string)($user['name'] ?? ''),
    'email' => (string)($user['email'] ?? ''),
    'pwd' => '',
    'pwd2' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = trim((string)($_POST['name'] ?? ''));
    $form['email'] = trim((string)($_POST['email'] ?? ''));
    $form['pwd'] = (string)($_POST['pwd'] ?? '');
    $form['pwd2'] = (string)($_POST['pwd2'] ?? '');

    if ($form['name'] === '') {
        $errors['name'] = 'Le nom est obligatoire.';
    } elseif (mb_strlen($form['name']) < 2) {
        $errors['name'] = 'Le nom doit contenir au moins 2 caractères.';
    }

    if ($form['email'] === '') {
        $errors['email'] = "L'email est obligatoire.";
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Format d'email invalide.";
    } else {
        $existingUser = getUserByEmail($form['email']);
        if ($existingUser && (int)$existingUser['id'] !== $currentUserId) {
            $errors['email'] = 'Cet email est déjà utilisé.';
        }
    }

    $pwd = trim($form['pwd']);
    $pwd2 = trim($form['pwd2']);

    if ($pwd !== '' || $pwd2 !== '') {
        if (mb_strlen($pwd) < 6) {
            $errors['pwd'] = 'Mot de passe trop court (min 6 caractères).';
        }
        if ($pwd !== $pwd2) {
            $errors['pwd2'] = 'Les mots de passe ne correspondent pas.';
        }
    }

    if (empty($errors)) {
        updateUser($currentUserId, [
            'name' => $form['name'],
            'email' => $form['email'],
            'role' => (string)($user['role'] ?? 'collaborateur'),
        ]);

        if ($pwd !== '') {
            updateUserPassword($currentUserId, $pwd);
        }

        $_SESSION['user']['name'] = $form['name'];
        $_SESSION['user']['email'] = $form['email'];

        $user = getUserById($currentUserId);
        $success = 'Paramètres enregistrés avec succès.';
        $form['pwd'] = '';
        $form['pwd2'] = '';
    }
}

$roleLabel = match ((string)($user['role'] ?? '')) {
    'admin' => 'Administrateur',
    'collaborateur' => 'Collaborateur',
    'client' => 'Client',
    default => (string)($user['role'] ?? '—'),
};

$activePage = 'settings';
$pageTitle = 'Paramètres';
$pageSubtitle = 'Compte & préférences';
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticketing — Paramètres</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body>
    <div class="app">
        <?php require __DIR__ . '/partials/sidebar.php'; ?>

        <div class="main">
            <?php require __DIR__ . '/partials/topbar.php'; ?>

            <main class="content">
                <form class="card form-card" action="settings.php" method="post" novalidate>
                    <h2 class="card-title">Informations du compte</h2>

                    <?php if ($success !== ''): ?>
                        <div class="alert alert-success" role="status">
                            <?= e($success) ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-grid">
                        <div class="field">
                            <label for="name">Nom</label>
                            <input id="name" name="name" type="text" value="<?= e($form['name']) ?>" />
                            <?php if (isset($errors['name'])): ?>
                                <div class="error-text"><?= e($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label for="email">Email</label>
                            <input id="email" name="email" type="email" value="<?= e($form['email']) ?>" />
                            <?php if (isset($errors['email'])): ?>
                                <div class="error-text"><?= e($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label>Rôle</label>
                            <input type="text" value="<?= e($roleLabel) ?>" disabled />
                        </div>
                    </div>

                    <div class="divider"></div>

                    <h2 class="card-title">Mot de passe</h2>

                    <div class="form-grid">
                        <div class="field">
                            <label for="pwd">Nouveau mot de passe</label>
                            <input id="pwd" name="pwd" type="password" />
                            <?php if (isset($errors['pwd'])): ?>
                                <div class="error-text"><?= e($errors['pwd']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="field">
                            <label for="pwd2">Confirmer</label>
                            <input id="pwd2" name="pwd2" type="password" />
                            <?php if (isset($errors['pwd2'])): ?>
                                <div class="error-text"><?= e($errors['pwd2']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a class="btn btn-ghost" href="profile.php">Annuler</a>
                        <button class="btn btn-primary" type="submit">Enregistrer</button>
                    </div>
                </form>
            </main>
        </div>
    </div>
</body>

</html>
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

/*
|--------------------------------------------------------------------------
| Récupération du profil complet depuis la BDD
|--------------------------------------------------------------------------
*/
$user = getUserById($currentUserId);

if (!$user) {
    $user = [
        'name' => $currentUser['name'] ?? 'Utilisateur',
        'email' => $currentUser['email'] ?? '—',
        'role' => $currentUser['role'] ?? '—',
        'client_id' => $currentUser['client_id'] ?? null,
        'created_at' => null,
    ];
}

/*
|--------------------------------------------------------------------------
| Libellé rôle pour affichage
|--------------------------------------------------------------------------
*/
$roleLabel = match ((string)($user['role'] ?? '')) {
    'admin' => 'Administrateur',
    'collaborateur' => 'Collaborateur',
    'client' => 'Client',
    default => (string)($user['role'] ?? '—'),
};

/*
|--------------------------------------------------------------------------
| Client lié si applicable
|--------------------------------------------------------------------------
*/
$clientLabel = '—';
if (($user['role'] ?? '') === 'client' && !empty($user['client_id'])) {
    if (function_exists('getClientById')) {
        $client = getClientById((int)$user['client_id']);
        $clientLabel = $client['name'] ?? '—';
    } else {
        $clientLabel = 'Client lié';
    }
}

/*
|--------------------------------------------------------------------------
| Date de création formatée
|--------------------------------------------------------------------------
*/
$createdAtFormatted = '—';
if (!empty($user['created_at'])) {
    $createdAtFormatted = date('d/m/Y H:i', strtotime((string)$user['created_at']));
}

/*
|--------------------------------------------------------------------------
| Variables pour composants
|--------------------------------------------------------------------------
*/
$activePage = 'profile';
$pageTitle = 'Profil';
$pageSubtitle = 'Informations du compte';
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticketing — Profil</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body>
    <div class="app">

        <?php require __DIR__ . '/partials/sidebar.php'; ?>

        <div class="main">

            <?php require __DIR__ . '/partials/topbar.php'; ?>

            <main class="content">

                <section class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="card-title">Compte utilisateur</h2>
                            <p class="muted" style="margin: 6px 0 0 0;">
                                Informations personnelles et rôle dans l’application.
                            </p>
                        </div>
                    </div>

                    <div class="detail-info" style="margin-top: 16px;">
                        <div class="info">
                            <p class="info-label">Nom</p>
                            <p class="info-value"><?= e((string)($user['name'] ?? '—')) ?></p>
                        </div>

                        <div class="info">
                            <p class="info-label">Email</p>
                            <p class="info-value"><?= e((string)($user['email'] ?? '—')) ?></p>
                        </div>

                        <div class="info">
                            <p class="info-label">Rôle</p>
                            <p class="info-value"><?= e($roleLabel) ?></p>
                        </div>

                        <div class="info">
                            <p class="info-label">Client lié</p>
                            <p class="info-value"><?= e($clientLabel) ?></p>
                        </div>

                        <div class="info">
                            <p class="info-label">Compte créé le</p>
                            <p class="info-value"><?= e($createdAtFormatted) ?></p>
                        </div>
                    </div>
                </section>

            </main>
        </div>
    </div>
</body>

</html>
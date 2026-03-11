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
$currentRole = (string)($currentUser['role'] ?? '');

if ($currentRole !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['role_update'])) {
    $userId = (int)($_POST['user_id'] ?? 0);
    $newRole = trim((string)($_POST['new_role'] ?? ''));

    if ($userId <= 0) {
        $error = 'Utilisateur invalide.';
    } elseif ($userId === $currentUserId) {
        $error = 'Vous ne pouvez pas modifier votre propre rôle.';
    } else {
        $updated = updateUserRole($userId, $newRole);

        if ($updated) {
            $success = 'Rôle mis à jour avec succès.';
        } else {
            $error = 'Impossible de mettre à jour le rôle.';
        }
    }
}

$users = getAllUsersOrderedByRole();

$groupedUsers = [
    'admin' => [],
    'collaborateur' => [],
    'client' => [],
];

foreach ($users as $user) {
    $role = (string)($user['role'] ?? '');
    if (!isset($groupedUsers[$role])) {
        $groupedUsers[$role] = [];
    }
    $groupedUsers[$role][] = $user;
}

function roleLabel(string $role): string
{
    return match ($role) {
        'admin' => 'Administrateur',
        'collaborateur' => 'Collaborateur',
        'client' => 'Client',
        default => $role,
    };
}

$activePage = 'users-admin';
$pageTitle = 'Gestion des utilisateurs';
$pageSubtitle = 'Attribution et modification des rôles';
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticketing — Gestion des utilisateurs</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body>
    <div class="app">
        <?php require __DIR__ . '/partials/sidebar.php'; ?>

        <div class="main">
            <?php require __DIR__ . '/partials/topbar.php'; ?>

            <main class="content">

                <?php if ($success !== ''): ?>
                    <div class="alert alert-success" role="status">
                        <?= e($success) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-error" role="alert">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <?php foreach ($groupedUsers as $role => $roleUsers): ?>
                    <section class="card" style="margin-bottom: 20px;">
                        <div class="card-header">
                            <div>
                                <h2 class="card-title"><?= e(roleLabel($role)) ?></h2>
                                <p class="muted" style="margin: 6px 0 0 0;">
                                    <?= e((string)count($roleUsers)) ?> utilisateur(s)
                                </p>
                            </div>
                        </div>

                        <div class="table">
                            <div class="table-row table-head">
                                <div>Nom</div>
                                <div>Email</div>
                                <div>Rôle actuel</div>
                                <div>Modifier</div>
                            </div>

                            <?php if (empty($roleUsers)): ?>
                                <div class="table-row">
                                    <div>—</div>
                                    <div>—</div>
                                    <div>—</div>
                                    <div>Aucun utilisateur</div>
                                </div>
                            <?php else: ?>
                                <?php foreach ($roleUsers as $user): ?>
                                    <div class="table-row">
                                        <div><?= e((string)$user['name']) ?></div>
                                        <div><?= e((string)$user['email']) ?></div>
                                        <div><?= e(roleLabel((string)$user['role'])) ?></div>
                                        <div>
                                            <?php if ((int)$user['id'] === $currentUserId): ?>
                                                <span class="muted">Vous</span>
                                            <?php else: ?>
                                                <form method="post" style="display:flex; gap:8px; align-items:center;">
                                                    <input type="hidden" name="role_update" value="1">
                                                    <input type="hidden" name="user_id" value="<?= e((string)$user['id']) ?>">

                                                    <select name="new_role">
                                                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                                                        <option value="collaborateur" <?= $user['role'] === 'collaborateur' ? 'selected' : '' ?>>Collaborateur</option>
                                                        <option value="client" <?= $user['role'] === 'client' ? 'selected' : '' ?>>Client</option>
                                                    </select>

                                                    <button class="btn btn-primary" type="submit">Mettre à jour</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endforeach; ?>

            </main>
        </div>
    </div>
</body>

</html>
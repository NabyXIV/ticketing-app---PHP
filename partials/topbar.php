<?php
declare(strict_types=1);

$user = $_SESSION['user'] ?? [];
$userName = (string)($user['name'] ?? 'Utilisateur');
$userRole = (string)($user['role'] ?? '—');

$roleLabel = match ($userRole) {
    'admin' => 'Administrateur',
    'collaborateur' => 'Collaborateur',
    'client' => 'Client',
    default => 'Utilisateur',
};

$initial = mb_strtoupper(mb_substr($userName, 0, 1));
$pageTitle = $pageTitle ?? 'Page';
$pageSubtitle = $pageSubtitle ?? '';
?>
<header class="topbar">
    <div>
        <h1 class="page-title"><?= e($pageTitle) ?></h1>
        <p class="page-subtitle"><?= e($pageSubtitle) ?></p>
    </div>

    <a class="user-chip" href="profile.php" aria-label="Voir mon profil">
        <span class="user-avatar" aria-hidden="true"><?= e($initial) ?></span>
        <div class="user-meta">
            <p class="user-name"><?= e($userName) ?></p>
            <p class="user-role"><?= e($roleLabel) ?></p>
        </div>
    </a>
</header>
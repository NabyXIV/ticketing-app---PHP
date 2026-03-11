<?php
declare(strict_types=1);

$user = $_SESSION['user'] ?? null;
$role = $user['role'] ?? '';

$activePage = $activePage ?? '';

function isActive(string $page, string $activePage): string
{
    return $page === $activePage ? 'active' : '';
}
?>
<aside class="sidebar" aria-label="Navigation principale">
    <div class="sidebar-top">
        <a class="brand" href="dashboard.php">Ticketing</a>
        <p class="brand-sub">Gestion des tickets</p>
    </div>

    <nav class="sidebar-nav">
        <a class="nav-link <?= isActive('dashboard', $activePage) ?>" href="dashboard.php">Tableau de bord</a>

        <?php if (in_array($role, ['admin', 'collaborateur', 'client'], true)): ?>
            <a class="nav-link <?= isActive('projects', $activePage) ?>" href="projects.php">Projets</a>
            <a class="nav-link <?= isActive('tickets', $activePage) ?>" href="tickets.php">Tickets</a>
        <?php endif; ?>

        <?php if (in_array($role, ['admin', 'collaborateur'], true)): ?>
            <a class="nav-link <?= isActive('ticket-create', $activePage) ?>" href="ticket-create.php">Créer un ticket</a>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
            <a class="nav-link <?= isActive('users-admin', $activePage) ?>" href="users-admin.php">
                Utilisateurs
            </a>
        <?php endif; ?>

        <a class="nav-link <?= isActive('profile', $activePage) ?>" href="profile.php">Profil</a>
        <a class="nav-link <?= isActive('settings', $activePage) ?>" href="settings.php">Paramètres</a>
    </nav>


    <div class="sidebar-bottom">
        <a class="nav-link" href="logout.php">Déconnexion</a>
    </div>
</aside>
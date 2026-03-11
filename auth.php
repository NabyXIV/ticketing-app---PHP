<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Veuillez remplir tous les champs.';
    } else {
        $stmt = $pdo->prepare('SELECT id, client_id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = 'Email ou mot de passe incorrect.';
        } elseif (!password_verify($password, $user['password_hash'])) {
            $error = 'Email ou mot de passe incorrect.';
        } else {
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'client_id' => $user['client_id'] !== null ? (int)$user['client_id'] : null,
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];

            header('Location: dashboard.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticketing — Connexion</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body class="auth-page">
    <main class="auth-card" role="main">
        <header class="auth-header">
            <h1>Connexion</h1>
            <p>Accédez à votre espace de gestion de tickets.</p>
        </header>

        <?php if ($error !== ''): ?>
            <p class="form-hint" style="color: #c0392b;"><?= e($error) ?></p>
        <?php endif; ?>

        <form action="auth.php" method="post" class="form">
            <div class="field">
                <label for="email">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    placeholder="ex: nom@entreprise.com"
                    value="<?= e((string)($_POST['email'] ?? '')) ?>" />
            </div>

            <div class="field">
                <label for="password">Mot de passe</label>
                <input id="password" name="password" type="password" placeholder="••••••••" />
            </div>

            <button class="btn btn-primary" type="submit">Se connecter</button>

            <p class="form-hint">
                Pas encore de compte ? <a class="link" href="signup.php">S'inscrire</a>
            </p>
        </form>
    </main>
</body>

</html>
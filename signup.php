<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['pwd'] ?? '');
    $confirmPassword = (string)($_POST['pwd2'] ?? '');

    if ($name === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $error = 'Veuillez remplir tous les champs.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Adresse email invalide.';
    } elseif (mb_strlen($password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $checkStmt->execute([$email]);
        $existingUser = $checkStmt->fetch();

        if ($existingUser) {
            $error = 'Un compte existe déjà avec cet email.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare('
                INSERT INTO users (client_id, name, email, password_hash, role, created_at)
                VALUES (NULL, ?, ?, ?, "collaborateur", NOW())
            ');

            $created = $stmt->execute([$name, $email, $passwordHash]);

            if ($created) {
                $success = 'Compte créé avec succès. Vous pouvez maintenant vous connecter.';
            } else {
                $error = 'Impossible de créer le compte.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticketing — Inscription</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body>
    <main class="auth-page">
        <section class="auth-card" aria-label="Inscription">
            <header class="auth-header">
                <h1>Créer un compte</h1>
                <p>Inscription</p>
            </header>

            <?php if ($error !== ''): ?>
                <p class="form-hint" style="color: #c0392b;"><?= e($error) ?></p>
            <?php endif; ?>

            <?php if ($success !== ''): ?>
                <p class="form-hint" style="color: #1e8449;"><?= e($success) ?></p>
                <p class="form-hint">
                    <a class="link" href="auth.php">Aller à la connexion</a>
                </p>
            <?php endif; ?>

            <form class="form" action="signup.php" method="post">
                <div class="field">
                    <label for="name">Nom *</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        required
                        placeholder="Ex: Nora Benali"
                        value="<?= e((string)($_POST['name'] ?? '')) ?>" />
                </div>

                <div class="field">
                    <label for="email">Email *</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        required
                        placeholder="ex: nora@mail.com"
                        value="<?= e((string)($_POST['email'] ?? '')) ?>" />
                </div>

                <div class="field">
                    <label for="pwd">Mot de passe *</label>
                    <input id="pwd" name="pwd" type="password" required />
                </div>

                <div class="field">
                    <label for="pwd2">Confirmer *</label>
                    <input id="pwd2" name="pwd2" type="password" required />
                </div>

                <button class="btn btn-primary" type="submit">Créer le compte</button>

                <p class="form-hint">
                    Déjà un compte ? <a class="link" href="auth.php">Se connecter</a>
                </p>
            </form>
        </section>
    </main>
</body>

</html>
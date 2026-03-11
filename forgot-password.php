<?php
require_once __DIR__ . '/TicketService.php';

$errors = [];
$success = false;
$email = '';

/**
 * Traitement POST
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');

    // Validation
    if ($email === '') {
        $errors['email'] = "L'email est obligatoire.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Format d'email invalide.";
    }

    // Si aucune erreur
    if (empty($errors)) {

        // Ici plus tard :
        // - vérifier si l'utilisateur existe en base
        // - générer un token
        // - envoyer email

        // Démo statique
        $success = true;
    }
}
?>
<!doctype html>
<html lang="fr">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Ticketing — Mot de passe perdu</title>
    <link rel="stylesheet" href="assets/css/style.css" />
</head>

<body>
    <main class="auth-page">
        <section class="auth-card" aria-label="Mot de passe perdu">
            <header class="auth-header">
                <h1>Mot de passe perdu</h1>
                <p>On t’envoie un lien de réinitialisation (démo).</p>
            </header>

            <?php if ($success): ?>
                <div class="card" style="margin-bottom:15px;">
                    <p class="kpi-label">
                        ✅ Si un compte existe pour <strong><?= e($email) ?></strong>,
                        un lien de réinitialisation a été envoyé.
                    </p>
                </div>
            <?php endif; ?>

            <form class="form" action="" method="post" novalidate>
                <div class="field">
                    <label for="email">Email *</label>
                    <input 
                        id="email" 
                        name="email" 
                        type="email"
                        value="<?= e($email) ?>"
                        placeholder="ex: nora@mail.com" 
                    />

                    <?php if (!empty($errors['email'])): ?>
                        <div class="error-text">
                            <?= e($errors['email']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <button class="btn btn-primary" type="submit">
                    Envoyer le lien
                </button>

                <p class="form-hint">
                    <a class="link" href="auth.php">← Retour connexion</a>
                </p>
            </form>
        </section>
    </main>
</body>

</html>
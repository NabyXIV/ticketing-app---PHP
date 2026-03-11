<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

/*
|--------------------------------------------------------------------------
| Déconnexion utilisateur
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_ACTIVE) {

    // vider les variables de session
    $_SESSION = [];

    // détruire le cookie de session si présent
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    // détruire la session
    session_destroy();
}

/*
|--------------------------------------------------------------------------
| Redirection vers la page d'authentification
|--------------------------------------------------------------------------
*/

header('Location: auth.php');
exit;
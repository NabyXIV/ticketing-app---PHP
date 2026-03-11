<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Récupérer tous les utilisateurs
 */
function readUsers(): array
{
    global $pdo;

    $stmt = $pdo->query("
        SELECT id, name, email, role, created_at
        FROM users
        ORDER BY name
    ");

    return $stmt->fetchAll();
}

/**
 * Chercher un utilisateur par ID
 */
function getUserById(int $id): ?array
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, name, email, role, created_at
        FROM users
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$id]);
    $user = $stmt->fetch();

    return $user ?: null;
}

/**
 * Chercher un utilisateur par email
 */
function getUserByEmail(string $email): ?array
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT *
        FROM users
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->execute([$email]);
    $user = $stmt->fetch();

    return $user ?: null;
}

/**
 * Chercher un utilisateur par nom
 */
function getUserByName(string $name): ?array
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT id, name, email, role
        FROM users
        WHERE name = ?
        LIMIT 1
    ");

    $stmt->execute([$name]);
    $user = $stmt->fetch();

    return $user ?: null;
}

/**
 * Validation des données utilisateur
 */
function validateUser(array $post, ?int $excludeId = null): array
{
    $errors = [];

    $values = [
        'name' => trim((string)($post['name'] ?? '')),
        'email' => trim((string)($post['email'] ?? '')),
        'password' => (string)($post['password'] ?? ''),
        'password_confirm' => (string)($post['password_confirm'] ?? ''),
        'role' => trim((string)($post['role'] ?? 'collaborateur')),
    ];

    if ($values['name'] === '') {
        $errors['name'] = "Le nom est obligatoire.";
    } elseif (mb_strlen($values['name']) < 2) {
        $errors['name'] = "Le nom doit contenir au moins 2 caractères.";
    }

    if ($values['email'] === '') {
        $errors['email'] = "L'email est obligatoire.";
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "L'email n'est pas valide.";
    }

    $existing = getUserByEmail($values['email']);

    if ($existing && (!$excludeId || (int)$existing['id'] !== $excludeId)) {
        $errors['email'] = "Cet email est déjà utilisé.";
    }

    if (!in_array($values['role'], ['collaborateur', 'manager', 'admin', 'client'], true)) {
        $errors['role'] = "Rôle invalide.";
    }

    $needsPassword = $excludeId === null;

    if ($needsPassword) {
        if ($values['password'] === '') {
            $errors['password'] = "Le mot de passe est obligatoire.";
        } elseif (mb_strlen($values['password']) < 6) {
            $errors['password'] = "Le mot de passe doit contenir au moins 6 caractères.";
        }

        if ($values['password'] !== $values['password_confirm']) {
            $errors['password_confirm'] = "Les mots de passe ne correspondent pas.";
        }
    }

    return [$values, $errors];
}

/**
 * Création d'utilisateur
 */
function createUser(array $values): array
{
    global $pdo;

    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password, role, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");

    $stmt->execute([
        $values['name'],
        $values['email'],
        password_hash($values['password'], PASSWORD_DEFAULT),
        $values['role']
    ]);

    $id = (int)$pdo->lastInsertId();

    return getUserById($id);
}

/**
 * Mise à jour utilisateur
 */
function updateUser(int $id, array $values): ?array
{
    global $pdo;

    $stmt = $pdo->prepare("
        UPDATE users
        SET name = ?, email = ?, role = ?
        WHERE id = ?
    ");

    $stmt->execute([
        $values['name'],
        $values['email'],
        $values['role'],
        $id
    ]);

    return getUserById($id);
}

/**
 * Supprimer utilisateur
 */
function deleteUser(int $id): bool
{
    global $pdo;

    $stmt = $pdo->prepare("
        DELETE FROM users
        WHERE id = ?
    ");

    return $stmt->execute([$id]);
}

/**
 * Authentification utilisateur
 */
function authenticateUser(string $email, string $password): ?array
{
    $user = getUserByEmail($email);

    if (!$user) {
        return null;
    }

    if (!password_verify($password, $user['password'])) {
        return null;
    }

    return $user;
}

/**
 * Récupérer tous les collaborateurs
 */
function getCollaborators(): array
{
    global $pdo;

    $stmt = $pdo->query("
        SELECT id, name, role
        FROM users
        WHERE role IN ('collaborateur','manager','admin')
        ORDER BY name
    ");

    return $stmt->fetchAll();
}

function updateUserPassword(int $id, string $plainPassword): bool
{
    global $pdo;

    $stmt = $pdo->prepare("
        UPDATE users
        SET password_hash = ?
        WHERE id = ?
    ");

    return $stmt->execute([
        password_hash($plainPassword, PASSWORD_DEFAULT),
        $id
    ]);
}

function getAllUsersOrderedByRole(): array
{
    global $pdo;

    $stmt = $pdo->query("
        SELECT id, client_id, name, email, role, created_at
        FROM users
        ORDER BY
            CASE role
                WHEN 'admin' THEN 1
                WHEN 'collaborateur' THEN 2
                WHEN 'client' THEN 3
                ELSE 4
            END,
            name ASC
    ");

    return $stmt->fetchAll();
}

function updateUserRole(int $userId, string $newRole): bool
{
    global $pdo;

    $allowedRoles = ['admin', 'collaborateur', 'client'];

    if (!in_array($newRole, $allowedRoles, true)) {
        return false;
    }

    $stmt = $pdo->prepare("
        UPDATE users
        SET role = ?
        WHERE id = ?
    ");

    return $stmt->execute([$newRole, $userId]);
}
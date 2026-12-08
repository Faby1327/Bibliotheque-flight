<?php

class AccessControl
{
    public static function requireAuthenticated(): bool
    {
        $userId = filter_var(
            $_SESSION['auth_user']['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $sessionEmail = $_SESSION['auth_user']['email'] ?? null;

        if ($userId !== false && is_string($sessionEmail)) {
            $user = (new Utilisateur())->getById($userId);
            if ($user !== null && strcasecmp($sessionEmail, $user['email']) === 0) {
                $_SESSION['auth_user'] = [
                    'id' => (int) $user['id'],
                    'nom' => $user['nom'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                ];

                return true;
            }
        }

        unset($_SESSION['auth_user']);
        session_regenerate_id(true);
        Flight::redirect('/connexion');
        return false;
    }

    public static function requireAdmin(): bool
    {
        if (!self::requireAuthenticated()) {
            return false;
        }

        if (($_SESSION['auth_user']['role'] ?? null) === 'admin') {
            return true;
        }

        Flight::response()->status(403);
        Flight::render('auth/forbidden', ['title' => 'Accès interdit']);
        return false;
    }

    public static function requireMember(): bool
    {
        if (!self::requireAuthenticated()) {
            return false;
        }

        if (($_SESSION['auth_user']['role'] ?? null) === 'membre') {
            return true;
        }

        Flight::response()->status(403);
        Flight::render('auth/forbidden', ['title' => 'Accès interdit']);
        return false;
    }
}

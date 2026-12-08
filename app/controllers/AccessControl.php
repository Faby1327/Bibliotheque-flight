<?php

class AccessControl
{
    public static function requireAuthenticated(): bool
    {
        if (isset($_SESSION['auth_user']['id'])) {
            return true;
        }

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
        Flight::render('forbidden', ['title' => 'Accès interdit']);
        return false;
    }

}

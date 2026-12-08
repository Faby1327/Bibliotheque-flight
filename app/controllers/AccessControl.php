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

    public static function requireLibrarian(): bool
    {
        if (!self::requireAuthenticated()) {
            return false;
        }

        if (($_SESSION['auth_user']['role'] ?? null) === 'bibliothecaire') {
            return true;
        }

        Flight::response()->status(403);
        Flight::render('forbidden', ['title' => 'Accès interdit']);
        return false;
    }

}

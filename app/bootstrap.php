<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';

require_once __DIR__ . '/controllers/AccessControl.php';
require_once __DIR__ . '/controllers/HomeController.php';
require_once __DIR__ . '/models/Livre.php';
require_once __DIR__ . '/models/Utilisateur.php';
require_once __DIR__ . '/controllers/LivresController.php';
require_once __DIR__ . '/controllers/AuthController.php';

Flight::set('flight.views.path', __DIR__ . '/views');

return [
    'homeCtrl' => new HomeController(),
    'livresCtrl' => new LivresController(new Livre()),
    'authCtrl' => new AuthController(new Utilisateur()),
];


<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/I18n.php';

require_once __DIR__ . '/controllers/AccessControl.php';
require_once __DIR__ . '/controllers/HomeController.php';
require_once __DIR__ . '/models/AuditLog.php';
require_once __DIR__ . '/models/Livre.php';
require_once __DIR__ . '/models/Utilisateur.php';
require_once __DIR__ . '/models/Commande.php';
require_once __DIR__ . '/models/Dashboard.php';
require_once __DIR__ . '/controllers/AuditLogController.php';
require_once __DIR__ . '/controllers/LivresController.php';
require_once __DIR__ . '/controllers/CommandeController.php';
require_once __DIR__ . '/controllers/AuthController.php';

Flight::set('flight.views.path', __DIR__ . '/views');

$livre = new Livre();

return [
    'homeCtrl' => new HomeController(),
    'auditLogCtrl' => new AuditLogController(new AuditLog()),
    'livresCtrl' => new LivresController($livre),
    'commandeCtrl' => new CommandeController(new Commande(), $livre),
    'authCtrl' => new AuthController(new Utilisateur()),
];


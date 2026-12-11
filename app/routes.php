<?php

$controllers = $controllers ?? [];
$homeController = $controllers['homeCtrl'] ?? new HomeController();
$auditLogController = $controllers['auditLogCtrl'] ?? new AuditLogController(new AuditLog());
$livresController = $controllers['livresCtrl'] ?? new LivresController(new Livre());
$commandeController = $controllers['commandeCtrl'] ?? new CommandeController(new Commande(), new Livre());
$authController = $controllers['authCtrl'] ?? new AuthController(new Utilisateur());

Flight::route('GET /', static function (): void {
    Flight::redirect('/livres');
});
Flight::route('GET /admin/dashboard', [$homeController, 'adminDashboard']);
Flight::route('GET /admin/journal', [$auditLogController, 'index']);
Flight::route('GET /livres', [$livresController, 'index']);
Flight::route('GET /livres/nouveau', [$livresController, 'createForm']);
Flight::route('GET /livres/@id:[0-9]+', [$livresController, 'detail']);
Flight::route('GET /livres/@id:[0-9]+/modifier', [$livresController, 'editForm']);
Flight::route('POST /livres', [$livresController, 'store']);
Flight::route('POST /livres/@id:[0-9]+/modifier', [$livresController, 'update']);
Flight::route('POST /livres/@id:[0-9]+/supprimer', [$livresController, 'delete']);
Flight::route('GET /commandes', [$commandeController, 'index']);
Flight::route('GET /commandes/nouvelle', [$commandeController, 'createForm']);
Flight::route('POST /commandes/@id:[0-9]+/annuler', [$commandeController, 'cancelDraft']);
Flight::route('GET /commandes/@id:[0-9]+/modifier', [$commandeController, 'editForm']);
Flight::route('GET /commandes/@id:[0-9]+', [$commandeController, 'detail']);
Flight::route('POST /commandes', [$commandeController, 'store']);
Flight::route('POST /commandes/@id:[0-9]+/modifier', [$commandeController, 'updateDraft']);
Flight::route('GET /admin/commandes', [$commandeController, 'adminIndex']);
Flight::route('GET /admin/commandes/@id:[0-9]+', [$commandeController, 'adminDetail']);
Flight::route('POST /admin/commandes/@id:[0-9]+/valider', [$commandeController, 'validateDraft']);
Flight::route('POST /admin/commandes/@id:[0-9]+/refuser', [$commandeController, 'rejectDraft']);
Flight::route('POST /admin/commandes/@id:[0-9]+/livrer', [$commandeController, 'deliverValidated']);
Flight::route('GET /connexion', [$authController, 'loginForm']);
Flight::route('POST /connexion', [$authController, 'login']);
Flight::route('POST /verification-email/renvoyer', [$authController, 'resendEmailVerification']);
Flight::route('GET /verification-email', [$authController, 'verifyEmailForm']);
Flight::route('POST /verification-email', [$authController, 'verifyEmail']);
Flight::route('GET /mot-de-passe-oublie', [$authController, 'forgotPasswordForm']);
Flight::route('POST /mot-de-passe-oublie', [$authController, 'requestPasswordReset']);
Flight::route('GET /mot-de-passe-reinitialiser', [$authController, 'resetPasswordForm']);
Flight::route('POST /mot-de-passe-reinitialiser', [$authController, 'resetPassword']);
Flight::route('GET /inscription', [$authController, 'registerForm']);
Flight::route('POST /inscription', [$authController, 'register']);
Flight::route('GET /profil', [$authController, 'profile']);
Flight::route('POST /profil', [$authController, 'updateProfile']);
Flight::route('POST /profil/mot-de-passe', [$authController, 'updatePassword']);
Flight::route('POST /deconnexion', [$authController, 'logout']);


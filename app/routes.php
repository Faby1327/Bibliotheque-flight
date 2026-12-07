<?php

$controllers = $controllers ?? [];
$homeController = $controllers['homeCtrl'] ?? new HomeController();
$livresController = $controllers['livresCtrl'] ?? new LivresController(new Livre());
$authController = $controllers['authCtrl'] ?? new AuthController(new Utilisateur());

Flight::route('GET /', [$homeController, 'index']);
Flight::route('GET /livres', [$livresController, 'index']);
Flight::route('GET /livres/nouveau', [$livresController, 'createForm']);
Flight::route('GET /livres/@id:[0-9]+', [$livresController, 'detail']);
Flight::route('GET /livres/@id:[0-9]+/modifier', [$livresController, 'editForm']);
Flight::route('POST /livres', [$livresController, 'store']);
Flight::route('POST /livres/@id:[0-9]+/modifier', [$livresController, 'update']);
Flight::route('POST /livres/@id:[0-9]+/supprimer', [$livresController, 'delete']);
Flight::route('GET /connexion', [$authController, 'loginForm']);
Flight::route('POST /connexion', [$authController, 'login']);
Flight::route('GET /inscription', [$authController, 'registerForm']);
Flight::route('POST /inscription', [$authController, 'register']);
Flight::route('POST /deconnexion', [$authController, 'logout']);


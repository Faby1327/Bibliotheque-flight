<?php

$controllers = $controllers ?? [];
$homeController = $controllers['homeCtrl'] ?? new HomeController();
$livresController = $controllers['livresCtrl'] ?? new LivresController(new Livre());

Flight::route('GET /', [$homeController, 'index']);
Flight::route('GET /livres', [$livresController, 'index']);
Flight::route('GET /livres/@id:[0-9]+', [$livresController, 'detail']);


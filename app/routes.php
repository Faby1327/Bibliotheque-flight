<?php

$controllers = $controllers ?? [];
$homeController = $controllers['homeCtrl'] ?? new HomeController();

Flight::route('GET /', [$homeController, 'index']);


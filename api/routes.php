<?php

require_once __DIR__ . '/Reponse.php';
require_once __DIR__ . '/v1/CommandePresenterV1.php';
require_once __DIR__ . '/v1/CommandeControllerV1.php';

$commandeApiV1 = new CommandeControllerV1(new Commande());

Flight::route('POST /api/v1/commandes', [$commandeApiV1, 'creer']);
Flight::route('GET /api/v1/commandes', [$commandeApiV1, 'lister']);
Flight::route('PUT /api/v1/commandes/@id:[0-9]+', [$commandeApiV1, 'modifier']);
Flight::route('DELETE /api/v1/commandes/@id:[0-9]+', [$commandeApiV1, 'supprimer']);
Flight::route('GET /api/v1/commandes/@id:[0-9]+', [$commandeApiV1, 'lire']);

Flight::route('/api/*', static function (): void {
    Reponse::erreur('Route API introuvable', 404);
});

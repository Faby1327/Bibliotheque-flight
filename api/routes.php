<?php

require_once __DIR__ . '/Reponse.php';
require_once __DIR__ . '/DeprecationMiddleware.php';
require_once __DIR__ . '/v1/CommandePresenterV1.php';
require_once __DIR__ . '/v1/CommandeControllerV1.php';
require_once __DIR__ . '/v2/CommandePresenterV2.php';
require_once __DIR__ . '/v2/CommandeControllerV2.php';

$commandeApiV1 = new CommandeControllerV1(new Commande());
$commandeApiV2 = new CommandeControllerV2(new Commande());

Flight::before('start', [new DeprecationMiddleware(), 'before']);

Flight::route('POST /api/v1/commandes', [$commandeApiV1, 'creer']);
Flight::route('GET /api/v1/commandes', [$commandeApiV1, 'lister']);
Flight::route('PUT /api/v1/commandes/@id:[0-9]+', [$commandeApiV1, 'modifier']);
Flight::route('DELETE /api/v1/commandes/@id:[0-9]+', [$commandeApiV1, 'supprimer']);
Flight::route('GET /api/v1/commandes/@id:[0-9]+', [$commandeApiV1, 'lire']);

Flight::route('POST /api/v2/commandes', [$commandeApiV2, 'creer']);
Flight::route('GET /api/v2/commandes', [$commandeApiV2, 'lister']);
Flight::route('PUT /api/v2/commandes/@id:[0-9]+', [$commandeApiV2, 'modifier']);
Flight::route('DELETE /api/v2/commandes/@id:[0-9]+', [$commandeApiV2, 'supprimer']);
Flight::route('GET /api/v2/commandes/@id:[0-9]+', [$commandeApiV2, 'lire']);

Flight::route('/api/*', static function (): void {
    $url = Flight::request()->url;
    if ($url === '/api/v2' || str_starts_with($url, '/api/v2/')) {
        Reponse::erreurV2('NOT_FOUND', 'Route API introuvable', [], 404);
        return;
    }
    Reponse::erreur('Route API introuvable', 404);
});

<?php

class CommandeControllerV1
{
    public function __construct(
        private Commande $commande
    ) {
    }

    public function lister(): void
    {
        Reponse::ok(array_map(
            [CommandePresenterV1::class, 'presenter'],
            $this->commande->getAll()
        ));
    }

    public function lire(string $id): void
    {
        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($orderId === false) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $commande = $this->commande->getPublicById($orderId);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        Reponse::ok(CommandePresenterV1::presenter($commande));
    }
}

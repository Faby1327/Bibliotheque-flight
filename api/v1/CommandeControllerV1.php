<?php

class CommandeControllerV1
{
    public function __construct(
        private Commande $commande
    ) {}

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

    public function creer(): void
    {
        $data = $this->lireCorpsJson();
        if ($data === null) {
            return;
        }

        $errors = $this->commande->valider($data);
        if ($errors !== []) {
            Reponse::erreur(reset($errors), 400);
            return;
        }

        $membreId = (int) $data['membre_id'];
        $statut = $data['statut'] ?? 'draft';
        $totalAr = $data['total_ar'] ?? 0;

        try {
            $id = $this->commande->createFromApi($membreId, $statut, (int) $totalAr);
        } catch (PDOException $exception) {
            Reponse::erreur('Membre introuvable ou données invalides', 400);
            return;
        }
        Flight::response()->header('Location', '/api/v1/commandes/' . $id);
        Reponse::ok(['id' => $id], 201);
    }

    public function modifier(string $id): void
    {
        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($orderId === false) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        $data = $this->lireCorpsJson();
        if ($data === null) {
            return;
        }
        if (array_diff(array_keys($data), ['statut', 'total_ar']) !== []) {
            Reponse::erreur('Seuls statut et total_ar peuvent être modifiés', 400);
            return;
        }

        $commande = $this->commande->getPublicById((int) $orderId);
        if ($commande === null) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $errors = $this->commande->valider(['membre_id' => $commande['membre_id']] + $data);
        if ($errors !== []) {
            Reponse::erreur(reset($errors), 400);
            return;
        }

        if (!$this->commande->updateFromApi((int) $orderId, $data)) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        Reponse::ok(['id' => (int) $orderId]);
    }

    public function supprimer(string $id): void
    {
        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($orderId === false) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        if (!$this->commande->deleteFromApi((int) $orderId)) {
            Reponse::erreur('Commande introuvable', 404);
            return;
        }
        Flight::json(null, 204);
    }

    private function lireCorpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }
        return $data;
    }
}

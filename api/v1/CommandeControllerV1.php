<?php

class CommandeControllerV1
{
    private PDO $connection;

    public function __construct(
        private Commande $commande
    ) {
        $this->connection = Database::getInstance()->getConnection();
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

    public function creer(): void
    {
        $data = $this->lireCorpsJson();
        if ($data === null) {
            return;
        }
        $membreId = filter_var($data['membre_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $statut = $data['statut'] ?? 'draft';
        $totalAr = $data['total_ar'] ?? 0;
        if ($membreId === false || !is_string($statut) || !in_array($statut, ['draft', 'validated', 'delivered', 'cancelled', 'rejected'], true)
            || filter_var($totalAr, FILTER_VALIDATE_INT) === false || (int) $totalAr < 0) {
            Reponse::erreur('Données de commande invalides', 400);
            return;
        }

        try {
            $statement = $this->connection->prepare(
                'INSERT INTO commandes (membre_id, statut, total_ar)
                 VALUES (:membre_id, :statut, :total_ar)'
            );
            $statement->execute([
                'membre_id' => (int) $membreId,
                'statut' => $statut,
                'total_ar' => (int) $totalAr,
            ]);
            $id = (int) $this->connection->lastInsertId();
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
        if (isset($data['statut']) && (!is_string($data['statut']) || !in_array($data['statut'], ['draft', 'validated', 'delivered', 'cancelled', 'rejected'], true))) {
            Reponse::erreur('Statut invalide', 400);
            return;
        }
        if (array_key_exists('total_ar', $data) && (filter_var($data['total_ar'], FILTER_VALIDATE_INT) === false || (int) $data['total_ar'] < 0)) {
            Reponse::erreur('total_ar doit être un entier positif ou nul', 400);
            return;
        }
        $fields = [];
        $parameters = ['id' => (int) $orderId];
        foreach (['statut', 'total_ar'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = $field . ' = :' . $field;
                $parameters[$field] = $data[$field];
            }
        }
        if ($fields !== []) {
            $statement = $this->connection->prepare(
                'UPDATE commandes SET ' . implode(', ', $fields) . ' WHERE id = :id'
            );
            $statement->execute($parameters);
        }
        $statement = $this->connection->prepare('SELECT 1 FROM commandes WHERE id = :id');
        $statement->execute(['id' => (int) $orderId]);
        if ($statement->fetchColumn() === false) {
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
        $statement = $this->connection->prepare('DELETE FROM commandes WHERE id = :id');
        $statement->execute(['id' => (int) $orderId]);
        if ($statement->rowCount() === 0) {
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

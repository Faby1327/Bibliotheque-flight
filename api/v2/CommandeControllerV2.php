<?php

class CommandeControllerV2
{
    public function __construct(
        private Commande $commande
    ) {}

    public function lister(): void
    {
        $query = Flight::request()->query;
        $page = filter_var(
            $query['page'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $limit = filter_var(
            $query['limite'] ?? 10,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $paginationErrors = [];
        if ($page === false) {
            $paginationErrors['page'] = 'Doit être un entier supérieur ou égal à 1.';
        }
        if ($limit === false) {
            $paginationErrors['limite'] = 'Doit être un entier supérieur ou égal à 1.';
        }
        if (
            $page !== false
            && $limit !== false
            && $page - 1 > intdiv(PHP_INT_MAX, $limit)
        ) {
            $paginationErrors['page'] = 'La page demandée est trop grande.';
        }
        if ($paginationErrors !== []) {
            $this->erreur('VALIDATION', 'Les paramètres de pagination sont invalides.', $paginationErrors);
            return;
        }

        $status = $query['statut'] ?? null;
        if ($status !== null && $status !== '' && (
            !is_string($status) || !in_array($status, Commande::STATUTS, true)
        )) {
            $this->erreur('VALIDATION', 'Le filtre est invalide.', [
                'statut' => 'Le statut est invalide.',
            ]);
            return;
        }
        $status = $status === '' ? null : $status;

        $offset = ($page - 1) * $limit;
        $rows = $this->commande->getAll($status, $limit, $offset);
        Reponse::ok([
            'data' => array_map([CommandePresenterV2::class, 'presenter'], $rows),
            'meta' => [
                'page' => $page,
                'limite' => $limit,
                'total' => $this->commande->countAll($status),
            ],
        ]);
    }

    public function lire(string $id): void
    {
        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($orderId === false) {
            $this->erreur('NOT_FOUND', 'Commande introuvable', [], 404);
            return;
        }

        $commande = $this->commande->getPublicById($orderId);
        if ($commande === null) {
            $this->erreur('NOT_FOUND', 'Commande introuvable', [], 404);
            return;
        }

        Reponse::ok(CommandePresenterV2::presenter($commande));
    }

    public function creer(): void
    {
        $data = $this->lireCorpsJson();
        if ($data === null) {
            return;
        }

        $errors = $this->commande->valider($data);
        if ($errors !== []) {
            $this->erreur('VALIDATION', 'Les données envoyées sont invalides.', $errors);
            return;
        }

        try {
            $id = $this->commande->createFromApi(
                (int) $data['membre_id'],
                $data['statut'] ?? 'draft',
                (int) ($data['total_ar'] ?? 0)
            );
        } catch (PDOException $exception) {
            $this->erreur('VALIDATION', 'Membre introuvable ou données invalides.', [
                'membre_id' => 'Le membre indiqué est introuvable ou les données sont invalides.',
            ]);
            return;
        }

        Flight::response()->header('Location', '/api/v2/commandes/' . $id);
        Reponse::ok(['id' => $id], 201);
    }

    public function modifier(string $id): void
    {
        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($orderId === false) {
            $this->erreur('NOT_FOUND', 'Commande introuvable', [], 404);
            return;
        }

        $data = $this->lireCorpsJson();
        if ($data === null) {
            return;
        }
        $unknownFields = array_diff(array_keys($data), ['statut', 'total_ar']);
        if ($unknownFields !== []) {
            $this->erreur('VALIDATION', 'Les champs envoyés ne sont pas modifiables.', [
                'champs' => 'Champs non modifiables : ' . implode(', ', $unknownFields),
            ]);
            return;
        }

        $commande = $this->commande->getPublicById($orderId);
        if ($commande === null) {
            $this->erreur('NOT_FOUND', 'Commande introuvable', [], 404);
            return;
        }

        $errors = $this->commande->valider(['membre_id' => $commande['membre_id']] + $data);
        if ($errors !== []) {
            $this->erreur('VALIDATION', 'Les données envoyées sont invalides.', $errors);
            return;
        }
        if (!$this->commande->updateFromApi($orderId, $data)) {
            $this->erreur('NOT_FOUND', 'Commande introuvable', [], 404);
            return;
        }

        Reponse::ok(['id' => $orderId]);
    }

    public function supprimer(string $id): void
    {
        $orderId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($orderId === false || !$this->commande->deleteFromApi((int) $orderId)) {
            $this->erreur('NOT_FOUND', 'Commande introuvable', [], 404);
            return;
        }

        Flight::json(null, 204);
    }

    private function lireCorpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            $this->erreur('INVALID_JSON', 'Corps JSON invalide.');
            return null;
        }

        return $data;
    }

    private function erreur(string $code, string $message, array $fields = [], int $status = 400): void
    {
        Reponse::erreurV2($code, $message, $fields, $status);
    }
}

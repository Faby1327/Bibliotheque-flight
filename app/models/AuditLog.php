<?php

class AuditLog
{
    public const ACTIONS = [
        'login_failed' => 'Connexion échouée',
        'book_soft_deleted' => 'Livre retiré du catalogue',
        'book_restored' => 'Livre restauré',
        'book_permanently_deleted' => 'Livre supprimé définitivement',
        'order_line_deleted' => 'Ligne de commande supprimée',
    ];

    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::getInstance()->getConnection();
    }

    public function record(
        ?int $userId,
        string $action,
        string $targetType,
        ?int $targetId,
        string $details
    ): void {
        if (!array_key_exists($action, self::ACTIONS)) {
            throw new InvalidArgumentException('Le type d’action à journaliser est invalide.');
        }

        $actorName = null;
        if ($userId !== null) {
            $userStatement = $this->connection->prepare(
                'SELECT nom FROM utilisateurs WHERE id = :id'
            );
            $userStatement->execute(['id' => $userId]);
            $actorName = $userStatement->fetchColumn();

            if (!is_string($actorName)) {
                throw new RuntimeException('Le compte à l’origine de l’action est introuvable.');
            }
        }

        $statement = $this->connection->prepare(
            'INSERT INTO AuditLog
                (utilisateur_id, acteur_nom, action, cible_type, cible_id, details)
             VALUES
                (:utilisateur_id, :acteur_nom, :action, :cible_type, :cible_id, :details)'
        );
        $statement->execute([
            'utilisateur_id' => $userId,
            'acteur_nom' => $actorName,
            'action' => $action,
            'cible_type' => $targetType,
            'cible_id' => $targetId,
            'details' => $details,
        ]);
    }

    public function getActors(): array
    {
        return $this->connection->query(
            'SELECT logs.utilisateur_id, logs.acteur_nom
             FROM AuditLog AS logs
             WHERE logs.utilisateur_id IS NOT NULL
               AND logs.id = (
                   SELECT MAX(latest.id)
                   FROM AuditLog AS latest
                   WHERE latest.utilisateur_id = logs.utilisateur_id
               )
             ORDER BY logs.acteur_nom COLLATE NOCASE'
        )->fetchAll();
    }

    public function getCount(array $filters): int
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $statement = $this->connection->prepare(
            'SELECT COUNT(*) FROM AuditLog' . $where
        );
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    public function getEntries(array $filters, int $limit, int $offset): array
    {
        [$where, $parameters] = $this->buildFilters($filters);
        $statement = $this->connection->prepare(
            'SELECT created_at, utilisateur_id, acteur_nom, action,
                    cible_type, cible_id, details
             FROM AuditLog' . $where . '
             ORDER BY created_at DESC, id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    private function buildFilters(array $filters): array
    {
        $conditions = [];
        $parameters = [];

        if (isset($filters['action']) && $filters['action'] !== '') {
            $conditions[] = 'action = :action';
            $parameters['action'] = $filters['action'];
        }

        if (isset($filters['utilisateur_id'])) {
            $conditions[] = 'utilisateur_id = :utilisateur_id';
            $parameters['utilisateur_id'] = $filters['utilisateur_id'];
        }

        if (isset($filters['du']) && $filters['du'] !== '') {
            $conditions[] = "created_at >= :du";
            $parameters['du'] = $filters['du'] . ' 00:00:00';
        }

        if (isset($filters['au']) && $filters['au'] !== '') {
            $conditions[] = "created_at < datetime(:au, '+1 day')";
            $parameters['au'] = $filters['au'];
        }

        return [
            $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions),
            $parameters,
        ];
    }
}

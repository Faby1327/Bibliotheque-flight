<?php

class Commande
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::getInstance()->getConnection();
    }

    public function getAllForMember(int $memberId): array
    {
        $statement = $this->connection->prepare(
            'SELECT id, statut, total_ar, created_at
             FROM commandes
             WHERE commandes.membre_id = :membre_id
             ORDER BY created_at DESC, id DESC'
        );
        $statement->execute(['membre_id' => $memberId]);

        return $statement->fetchAll();
    }

    public function getAllForAdmin(): array
    {
        $statement = $this->connection->query(
            'SELECT commandes.id, commandes.statut, commandes.total_ar, commandes.created_at,
                    utilisateurs.nom AS membre_nom, utilisateurs.email AS membre_email
             FROM commandes
             JOIN utilisateurs ON utilisateurs.id = commandes.membre_id
             ORDER BY commandes.created_at DESC, commandes.id DESC'
        );

        return $statement->fetchAll();
    }

    public function getForMemberById(int $memberId, int $orderId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, statut, total_ar, created_at
             FROM commandes
             WHERE id = :id AND membre_id = :membre_id'
        );
        $statement->execute([
            'id' => $orderId,
            'membre_id' => $memberId,
        ]);
        $commande = $statement->fetch();

        if ($commande === false) {
            return null;
        }

        return $this->loadLines($commande, $orderId);
    }

    public function getForAdminById(int $orderId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT commandes.id, commandes.membre_id, commandes.statut,
                    commandes.total_ar, commandes.created_at,
                    utilisateurs.nom AS membre_nom, utilisateurs.email AS membre_email
             FROM commandes
             JOIN utilisateurs ON utilisateurs.id = commandes.membre_id
             WHERE commandes.id = :id'
        );
        $statement->execute(['id' => $orderId]);
        $commande = $statement->fetch();

        if ($commande === false) {
            return null;
        }

        return $this->loadLines($commande, $orderId);
    }

    public function cancelDraft(int $memberId, int $orderId, int $actorId): bool
    {
        return $this->transitionStatus(
            $orderId,
            $actorId,
            'draft',
            'cancelled',
            $memberId
        );
    }

    public function decideDraft(int $orderId, string $status, int $actorId): bool
    {
        if (!in_array($status, ['validated', 'rejected'], true)) {
            throw new InvalidArgumentException('Le statut de décision est invalide.');
        }

        return $this->transitionStatus($orderId, $actorId, 'draft', $status);
    }

    public function deliverValidated(int $orderId, int $actorId): bool
    {
        return $this->transitionStatus($orderId, $actorId, 'validated', 'delivered');
    }

    private function loadLines(array $commande, int $orderId): array
    {
        $linesStatement = $this->connection->prepare(
            'SELECT livre_id, titre_livre, quantite, prix_unitaire_ar
             FROM commande_lignes
             WHERE commande_id = :commande_id
             ORDER BY id ASC'
        );
        $linesStatement->execute(['commande_id' => $orderId]);
        $commande['lignes'] = $linesStatement->fetchAll();

        $historyStatement = $this->connection->prepare(
            'SELECT ancien_statut, nouveau_statut, utilisateur_id, utilisateur_nom, created_at
             FROM historique_statuts_commandes
             WHERE commande_id = :commande_id
             ORDER BY created_at ASC, id ASC'
        );
        $historyStatement->execute(['commande_id' => $orderId]);
        $commande['historique_statuts'] = $historyStatement->fetchAll();

        return $commande;
    }

    public function createDraft(int $memberId, array $lines): int
    {
        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                "INSERT INTO commandes (membre_id, statut) VALUES (:membre_id, 'draft')"
            );
            $statement->execute(['membre_id' => $memberId]);
            $orderId = (int) $this->connection->lastInsertId();

            $this->recordStatusChange($orderId, null, 'draft', $memberId);
            $this->insertLines($orderId, $lines);

            $this->connection->commit();

            return $orderId;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function replaceDraftLines(int $memberId, int $orderId, array $lines): bool
    {
        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                "SELECT id FROM commandes
                 WHERE id = :id AND membre_id = :membre_id AND statut = 'draft'"
            );
            $statement->execute([
                'id' => $orderId,
                'membre_id' => $memberId,
            ]);

            if ($statement->fetch() === false) {
                $this->connection->rollBack();
                return false;
            }

            $linesStatement = $this->connection->prepare(
                'SELECT id, livre_id, titre_livre
                 FROM commande_lignes
                 WHERE commande_id = :commande_id
                 ORDER BY id ASC'
            );
            $linesStatement->execute(['commande_id' => $orderId]);
            $existingLines = $linesStatement->fetchAll();
            $remainingBookCounts = array_count_values(
                array_map(static fn (array $line): int => (int) $line['livre_id'], $lines)
            );

            foreach ($existingLines as $existingLine) {
                $bookId = (int) $existingLine['livre_id'];
                if (($remainingBookCounts[$bookId] ?? 0) > 0) {
                    $remainingBookCounts[$bookId]--;
                    continue;
                }

                (new AuditLog())->record(
                    $memberId,
                    'order_line_deleted',
                    'ligne de commande',
                    (int) $existingLine['id'],
                    'Ligne retirée de la commande #' . $orderId . ' : ' . $existingLine['titre_livre']
                );
            }

            $deleteStatement = $this->connection->prepare(
                'DELETE FROM commande_lignes WHERE commande_id = :commande_id'
            );
            $deleteStatement->execute(['commande_id' => $orderId]);

            $this->insertLines($orderId, $lines);
            $this->connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    private function insertLines(int $orderId, array $lines): void
    {
        $bookStatement = $this->connection->prepare(
            'SELECT id, titre, prix FROM livres WHERE id = :id AND deleted_at IS NULL'
        );
        $lineStatement = $this->connection->prepare(
            'INSERT INTO commande_lignes
                (commande_id, livre_id, titre_livre, quantite, prix_unitaire_ar)
             VALUES
                (:commande_id, :livre_id, :titre_livre, :quantite, :prix_unitaire_ar)'
        );

        foreach ($lines as $line) {
            $bookStatement->execute(['id' => $line['livre_id']]);
            $book = $bookStatement->fetch();
            if ($book === false) {
                throw new InvalidArgumentException('Un des livres choisis n’est plus disponible dans le catalogue.');
            }

            $lineStatement->execute([
                'commande_id' => $orderId,
                'livre_id' => (int) $book['id'],
                'titre_livre' => $book['titre'],
                'quantite' => $line['quantite'],
                'prix_unitaire_ar' => (int) $book['prix'],
            ]);
        }
    }

    private function transitionStatus(
        int $orderId,
        int $actorId,
        string $oldStatus,
        string $newStatus,
        ?int $memberId = null
    ): bool {
        $allowedTransitions = [
            'draft' => ['validated', 'rejected', 'cancelled'],
            'validated' => ['delivered'],
            'delivered' => [],
            'cancelled' => [],
            'rejected' => [],
        ];
        if (!in_array($newStatus, $allowedTransitions[$oldStatus] ?? [], true)) {
            throw new InvalidArgumentException('Cette transition de statut n’est pas autorisée.');
        }

        $this->connection->beginTransaction();
        try {
            $sql = 'UPDATE commandes
                    SET statut = :nouveau_statut
                    WHERE id = :id AND statut = :ancien_statut';
            $parameters = [
                'id' => $orderId,
                'ancien_statut' => $oldStatus,
                'nouveau_statut' => $newStatus,
            ];
            if ($memberId !== null) {
                $sql .= ' AND membre_id = :membre_id';
                $parameters['membre_id'] = $memberId;
            }

            $statement = $this->connection->prepare($sql);
            $statement->execute($parameters);
            if ($statement->rowCount() !== 1) {
                $this->connection->rollBack();
                return false;
            }

            $this->recordStatusChange($orderId, $oldStatus, $newStatus, $actorId);
            $this->connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            throw $exception;
        }
    }

    private function recordStatusChange(
        int $orderId,
        ?string $oldStatus,
        string $newStatus,
        int $actorId
    ): void {
        $actorStatement = $this->connection->prepare(
            'SELECT nom FROM utilisateurs WHERE id = :id'
        );
        $actorStatement->execute(['id' => $actorId]);
        $actorName = $actorStatement->fetchColumn();
        if (!is_string($actorName)) {
            throw new RuntimeException('Impossible d’enregistrer le changement : utilisateur introuvable.');
        }

        $statement = $this->connection->prepare(
            'INSERT INTO historique_statuts_commandes
                (commande_id, ancien_statut, nouveau_statut, utilisateur_id, utilisateur_nom)
             VALUES (:commande_id, :ancien_statut, :nouveau_statut, :utilisateur_id, :utilisateur_nom)'
        );
        $statement->execute([
            'commande_id' => $orderId,
            'ancien_statut' => $oldStatus,
            'nouveau_statut' => $newStatus,
            'utilisateur_id' => $actorId,
            'utilisateur_nom' => $actorName,
        ]);
    }
}

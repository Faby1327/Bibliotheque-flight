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

    public function cancelDraft(int $memberId, int $orderId): bool
    {
        $statement = $this->connection->prepare(
            "UPDATE commandes
             SET statut = 'cancelled'
             WHERE id = :id AND membre_id = :membre_id AND statut = 'draft'"
        );
        $statement->execute([
            'id' => $orderId,
            'membre_id' => $memberId,
        ]);

        return $statement->rowCount() === 1;
    }

    public function decideDraft(int $orderId, string $status): bool
    {
        if (!in_array($status, ['validated', 'rejected'], true)) {
            throw new InvalidArgumentException('Le statut de décision est invalide.');
        }

        $statement = $this->connection->prepare(
            "UPDATE commandes
             SET statut = :statut
             WHERE id = :id AND statut = 'draft'"
        );
        $statement->execute([
            'id' => $orderId,
            'statut' => $status,
        ]);

        return $statement->rowCount() === 1;
    }

    public function deliverValidated(int $orderId): bool
    {
        $statement = $this->connection->prepare(
            "UPDATE commandes
             SET statut = 'delivered'
             WHERE id = :id AND statut = 'validated'"
        );
        $statement->execute(['id' => $orderId]);

        return $statement->rowCount() === 1;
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
}

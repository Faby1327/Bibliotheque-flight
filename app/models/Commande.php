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
        return $this->connection->query(
            "SELECT commandes.id, commandes.statut, commandes.total_ar, commandes.created_at,
                    utilisateurs.nom AS membre_nom, utilisateurs.email AS membre_email,
                    COALESCE((
                        SELECT GROUP_CONCAT(commande_lignes.titre_livre || ' x ' || commande_lignes.quantite, ', ')
                        FROM commande_lignes
                        WHERE commande_lignes.commande_id = commandes.id
                    ), '') AS articles
             FROM commandes
             INNER JOIN utilisateurs ON utilisateurs.id = commandes.membre_id
             ORDER BY CASE commandes.statut WHEN 'draft' THEN 0 ELSE 1 END,
                      commandes.created_at DESC, commandes.id DESC"
        )->fetchAll();
    }

    public function getForAdminById(int $orderId): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT commandes.id, commandes.membre_id, commandes.statut,
                    commandes.total_ar, commandes.created_at,
                    utilisateurs.nom AS membre_nom, utilisateurs.email AS membre_email
             FROM commandes
             INNER JOIN utilisateurs ON utilisateurs.id = commandes.membre_id
             WHERE commandes.id = :id'
        );
        $statement->execute(['id' => $orderId]);
        $commande = $statement->fetch();

        if ($commande === false) {
            return null;
        }

        $linesStatement = $this->connection->prepare(
            'SELECT titre_livre, quantite, prix_unitaire_ar
             FROM commande_lignes
             WHERE commande_id = :commande_id
             ORDER BY id ASC'
        );
        $linesStatement->execute(['commande_id' => $orderId]);
        $commande['lignes'] = $linesStatement->fetchAll();

        return $commande;
    }

    public function updateStatus(int $orderId, string $status): bool
    {
        if (!in_array($status, ['validated', 'cancelled'], true)) {
            return false;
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

        $linesStatement = $this->connection->prepare(
            'SELECT titre_livre, quantite, prix_unitaire_ar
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

            $bookStatement = $this->connection->prepare(
                'SELECT id, titre, prix FROM livres WHERE id = :id'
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
                    throw new InvalidArgumentException('Un des livres choisis n’existe plus.');
                }

                $lineStatement->execute([
                    'commande_id' => $orderId,
                    'livre_id' => (int) $book['id'],
                    'titre_livre' => $book['titre'],
                    'quantite' => $line['quantite'],
                    'prix_unitaire_ar' => (int) $book['prix'],
                ]);
            }

            $this->connection->commit();

            return $orderId;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }
}

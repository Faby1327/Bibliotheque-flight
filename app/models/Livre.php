<?php

class Livre
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::getInstance()->getConnection();
    }

    public function getAll(
        ?string $search,
        ?int $categoryId,
        string $sort,
        string $direction,
        int $limit = 3,
        int $offset = 0,
        bool $lowStockOnly = false
    ): array
    {
        [$where, $parameters] = $this->buildFilters($search, $categoryId, $lowStockOnly);
        $columns = [
            'titre' => 'livres.titre',
            'auteur' => 'livres.auteur',
            'categorie' => 'categories.nom',
            'prix' => 'livres.prix',
        ];
        $sortColumn = $columns[$sort] ?? $columns['titre'];
        $sortDirection = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';

        $statement = $this->connection->prepare(
            'SELECT livres.id, livres.titre, livres.auteur, livres.description, livres.prix, livres.stock, livres.couverture,
                    categories.nom AS categorie
             FROM livres
             INNER JOIN categories ON categories.id = livres.categorie_id
             ' . $where .
            ' ORDER BY ' . $sortColumn . ' ' . $sortDirection .
            ' LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT livres.id, livres.titre, livres.auteur, livres.description, livres.prix, livres.stock, livres.couverture,
                    livres.categorie_id, categories.nom AS categorie
             FROM livres
             INNER JOIN categories ON categories.id = livres.categorie_id
             WHERE livres.id = :id AND livres.deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        $livre = $statement->fetch();

        return $livre === false ? null : $livre;
    }

    public function getCategories(): array
    {
        return $this->connection
            ->query('SELECT id, nom FROM categories ORDER BY nom ASC')
            ->fetchAll();
    }

    public function getOrderableBooks(): array
    {
        return $this->connection
            ->query('SELECT id, titre, prix, stock FROM livres WHERE deleted_at IS NULL AND stock > 0 ORDER BY titre ASC')
            ->fetchAll();
    }

    public function getCount(?string $search, ?int $categoryId, bool $lowStockOnly = false): int
    {
        [$where, $parameters] = $this->buildFilters($search, $categoryId, $lowStockOnly);
        $statement = $this->connection->prepare(
            'SELECT COUNT(*) FROM livres
             INNER JOIN categories ON categories.id = livres.categorie_id' . $where
        );
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    public function getDeletedBooks(int $limit, int $offset): array
    {
        $statement = $this->connection->prepare(
            'SELECT livres.id, livres.titre, livres.auteur, livres.prix, livres.deleted_at,
                    categories.nom AS categorie
             FROM livres
             INNER JOIN categories ON categories.id = livres.categorie_id
             WHERE livres.deleted_at IS NOT NULL
             ORDER BY livres.deleted_at DESC, livres.id DESC
             LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function getDeletedCount(): int
    {
        return (int) $this->connection
            ->query('SELECT COUNT(*) FROM livres WHERE deleted_at IS NOT NULL')
            ->fetchColumn();
    }

    private function buildFilters(?string $search, ?int $categoryId, bool $lowStockOnly = false): array
    {
        $conditions = ['livres.deleted_at IS NULL'];
        $parameters = [];

        if ($search !== null && $search !== '') {
            $conditions[] = '(livres.titre LIKE :search OR livres.auteur LIKE :search OR livres.description LIKE :search)';
            $parameters['search'] = '%' . $search . '%';
        }

        if ($categoryId !== null) {
            $conditions[] = 'livres.categorie_id = :category_id';
            $parameters['category_id'] = $categoryId;
        }

        if ($lowStockOnly) {
            $conditions[] = 'livres.stock <= :stock_threshold';
            $parameters['stock_threshold'] = LOW_STOCK_THRESHOLD;
        }

        return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $parameters];
    }

    public function create(array $data): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO livres (titre, auteur, description, categorie_id, prix, stock, couverture)
             VALUES (:titre, :auteur, :description, :categorie_id, :prix, :stock, :couverture)'
        );
        $statement->execute([
            'titre' => $data['titre'],
            'auteur' => $data['auteur'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'categorie_id' => $data['categorie_id'],
            'prix' => $data['prix'],
            'stock' => $data['stock'],
            'couverture' => $data['couverture'] ?? null,
        ]);

        return (int) $this->connection->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE livres
             SET titre = :titre, auteur = :auteur, description = :description,
                 categorie_id = :categorie_id, prix = :prix, stock = :stock, couverture = :couverture
             WHERE id = :id AND deleted_at IS NULL'
        );

        $statement->execute([
            'id' => $id,
            'titre' => $data['titre'],
            'auteur' => $data['auteur'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'categorie_id' => $data['categorie_id'],
            'prix' => $data['prix'],
            'stock' => $data['stock'],
            'couverture' => $data['couverture'] ?? null,
        ]);

        return $statement->rowCount() === 1;
    }

    public function delete(int $id, int $actorId): bool
    {
        $this->connection->beginTransaction();

        try {
            $bookStatement = $this->connection->prepare(
                'SELECT titre FROM livres WHERE id = :id AND deleted_at IS NULL'
            );
            $bookStatement->execute(['id' => $id]);
            $title = $bookStatement->fetchColumn();

            if (!is_string($title)) {
                $this->connection->rollBack();
                return false;
            }

            $statement = $this->connection->prepare(
                'UPDATE livres
                 SET deleted_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND deleted_at IS NULL'
            );
            $statement->execute(['id' => $id]);

            if ($statement->rowCount() !== 1) {
                $this->connection->rollBack();
                return false;
            }

            (new AuditLog())->record(
                $actorId,
                'book_soft_deleted',
                'livre',
                $id,
                'Livre retiré du catalogue : ' . $title
            );
            $this->connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function restore(int $id, int $actorId): bool
    {
        $this->connection->beginTransaction();

        try {
            $bookStatement = $this->connection->prepare(
                'SELECT titre FROM livres WHERE id = :id AND deleted_at IS NOT NULL'
            );
            $bookStatement->execute(['id' => $id]);
            $title = $bookStatement->fetchColumn();

            if (!is_string($title)) {
                $this->connection->rollBack();
                return false;
            }

            $statement = $this->connection->prepare(
                'UPDATE livres SET deleted_at = NULL WHERE id = :id AND deleted_at IS NOT NULL'
            );
            $statement->execute(['id' => $id]);

            if ($statement->rowCount() !== 1) {
                $this->connection->rollBack();
                return false;
            }

            (new AuditLog())->record(
                $actorId,
                'book_restored',
                'livre',
                $id,
                'Livre restauré dans le catalogue : ' . $title
            );
            $this->connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function permanentlyDelete(int $id, int $actorId): bool
    {
        $this->connection->beginTransaction();

        try {
            $bookStatement = $this->connection->prepare(
                'SELECT titre FROM livres WHERE id = :id AND deleted_at IS NOT NULL'
            );
            $bookStatement->execute(['id' => $id]);
            $title = $bookStatement->fetchColumn();

            if (!is_string($title)) {
                $this->connection->rollBack();
                return false;
            }

            $statement = $this->connection->prepare(
                'DELETE FROM livres WHERE id = :id AND deleted_at IS NOT NULL'
            );
            $statement->execute(['id' => $id]);

            if ($statement->rowCount() !== 1) {
                $this->connection->rollBack();
                return false;
            }

            (new AuditLog())->record(
                $actorId,
                'book_permanently_deleted',
                'livre',
                $id,
                'Livre supprimé définitivement de la corbeille : ' . $title
            );
            $this->connection->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function purgeExpiredDeletedBooks(int $retentionMinutes): int
    {
        if ($retentionMinutes < 1) {
            throw new InvalidArgumentException('Le délai de conservation doit être supérieur à zéro.');
        }

        $this->connection->beginTransaction();

        try {
            $expiredBooksStatement = $this->connection->prepare(
                "SELECT id, titre
                 FROM livres
                 WHERE deleted_at IS NOT NULL
                   AND deleted_at <= datetime('now', :retention)
                 ORDER BY deleted_at ASC, id ASC"
            );
            $expiredBooksStatement->execute([
                'retention' => '-' . $retentionMinutes . ' minutes',
            ]);
            $expiredBooks = $expiredBooksStatement->fetchAll();

            $deleteStatement = $this->connection->prepare(
                "DELETE FROM livres
                 WHERE id = :id
                   AND deleted_at IS NOT NULL
                   AND deleted_at <= datetime('now', :retention)"
            );
            $auditLog = new AuditLog();
            $deletedCount = 0;

            foreach ($expiredBooks as $book) {
                $deleteStatement->execute([
                    'id' => $book['id'],
                    'retention' => '-' . $retentionMinutes . ' minutes',
                ]);

                if ($deleteStatement->rowCount() !== 1) {
                    continue;
                }

                $auditLog->record(
                    null,
                    'book_permanently_deleted',
                    'livre',
                    (int) $book['id'],
                    'Suppression automatique après ' . $retentionMinutes
                        . ' minute(s) dans la corbeille : ' . $book['titre']
                );
                $deletedCount++;
            }

            $this->connection->commit();

            return $deletedCount;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

}

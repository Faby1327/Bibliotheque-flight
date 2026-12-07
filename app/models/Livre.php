<?php

class Livre
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::getInstance()->getConnection();
    }

    public function getAll(int $limit = 3, int $offset = 0): array
    {
        $statement = $this->connection->prepare(
            'SELECT livres.id, livres.titre, livres.auteur, livres.description,
                    categories.nom AS categorie
             FROM livres
             INNER JOIN categories ON categories.id = livres.categorie_id
             ORDER BY livres.titre ASC
             LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT livres.id, livres.titre, livres.auteur, livres.description,
                    livres.categorie_id, categories.nom AS categorie
             FROM livres
             INNER JOIN categories ON categories.id = livres.categorie_id
             WHERE livres.id = :id'
        );
        $statement->execute(['id' => $id]);
        $livre = $statement->fetch();

        return $livre === false ? null : $livre;
    }

    public function getCount(): int
    {
        return (int) $this->connection->query('SELECT COUNT(*) FROM livres')->fetchColumn();
    }

    public function getCategories(): array
    {
        return $this->connection
            ->query('SELECT id, nom FROM categories ORDER BY nom ASC')
            ->fetchAll();
    }

    public function create(array $data): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO livres (titre, auteur, description, categorie_id)
             VALUES (:titre, :auteur, :description, :categorie_id)'
        );
        $statement->execute([
            'titre' => $data['titre'],
            'auteur' => $data['auteur'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'categorie_id' => $data['categorie_id'],
        ]);

        return (int) $this->connection->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE livres
             SET titre = :titre, auteur = :auteur, description = :description,
                 categorie_id = :categorie_id
             WHERE id = :id'
        );

        return $statement->execute([
            'id' => $id,
            'titre' => $data['titre'],
            'auteur' => $data['auteur'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'categorie_id' => $data['categorie_id'],
        ]);
    }

    public function delete(int $id): bool
    {
        $statement = $this->connection->prepare('DELETE FROM livres WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }
}
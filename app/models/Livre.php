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
                    categories.nom AS categorie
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
}
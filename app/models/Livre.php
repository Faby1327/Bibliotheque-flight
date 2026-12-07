<?php

class Livre
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::getInstance()->getConnection();
    }

    public function lister(): array
    {
        $statement = $this->connection->query(
            'SELECT livres.id, livres.titre, livres.auteur, livres.description,
                    categories.nom AS categorie
             FROM livres
             INNER JOIN categories ON categories.id = livres.categorie_id
             ORDER BY livres.titre ASC'
        );

        return $statement->fetchAll();
    }

    public function trouverParId(int $id): ?array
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
}
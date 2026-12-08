<?php

class Utilisateur
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::getInstance()->getConnection();
    }

    public function getByEmail(string $email): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, nom, email, password_hash, role
             FROM utilisateurs
             WHERE email = :email'
        );
        $statement->execute(['email' => $email]);
        $utilisateur = $statement->fetch();

        return $utilisateur === false ? null : $utilisateur;
    }

    public function getById(int $id): ?array
    {
        $statement = $this->connection->prepare(
            'SELECT id, nom, email, role
             FROM utilisateurs
             WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $utilisateur = $statement->fetch();

        return $utilisateur === false ? null : $utilisateur;
    }

    public function create(string $nom, string $email, string $passwordHash): int
    {
        $statement = $this->connection->prepare(
            'INSERT INTO utilisateurs (nom, email, password_hash, role)
             VALUES (:nom, :email, :password_hash, :role)'
        );
        $statement->execute([
            'nom' => $nom,
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => 'membre',
        ]);

        return (int) $this->connection->lastInsertId();
    }

}
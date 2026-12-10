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

    public function emailExistsForAnotherUser(string $email, int $userId): bool
    {
        $statement = $this->connection->prepare(
            'SELECT 1
             FROM utilisateurs
             WHERE email = :email COLLATE NOCASE AND id != :id
             LIMIT 1'
        );
        $statement->execute([
            'email' => $email,
            'id' => $userId,
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function updateProfile(int $userId, string $nom, string $email): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE utilisateurs
             SET nom = :nom, email = :email
             WHERE id = :id'
        );
        $statement->execute([
            'nom' => $nom,
            'email' => $email,
            'id' => $userId,
        ]);

        return $statement->rowCount() > 0 || $this->getById($userId) !== null;
    }

    public function getPasswordHash(int $userId): ?string
    {
        $statement = $this->connection->prepare(
            'SELECT password_hash FROM utilisateurs WHERE id = :id'
        );
        $statement->execute(['id' => $userId]);
        $hash = $statement->fetchColumn();

        return is_string($hash) ? $hash : null;
    }

    public function updatePasswordHash(int $userId, string $passwordHash): bool
    {
        $statement = $this->connection->prepare(
            'UPDATE utilisateurs SET password_hash = :password_hash WHERE id = :id'
        );
        $statement->execute([
            'password_hash' => $passwordHash,
            'id' => $userId,
        ]);

        return $statement->rowCount() > 0;
    }

}
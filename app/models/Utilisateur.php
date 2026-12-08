<?php

class Utilisateur
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::getInstance()->getConnection();
        $this->ensurePasswordHashColumn();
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
            'role' => 'utilisateur',
        ]);

        return (int) $this->connection->lastInsertId();
    }

    private function ensurePasswordHashColumn(): void
    {
        $columns = $this->connection->query('PRAGMA table_info(utilisateurs)')->fetchAll();
        if ($columns === []) {
            return;
        }

        if (!in_array('password_hash', array_column($columns, 'name'), true)) {
            $this->connection->exec('ALTER TABLE utilisateurs ADD COLUMN password_hash TEXT');
        }
    }
}
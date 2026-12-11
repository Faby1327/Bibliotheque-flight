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

    public function registerPasswordResetRequest(string $emailHash): bool
    {
        $this->connection->beginTransaction();

        try {
            $this->connection->exec(
                "DELETE FROM password_reset_requests
                 WHERE requested_at < datetime('now', '-1 day')"
            );

            $statement = $this->connection->prepare(
                "INSERT INTO password_reset_requests (email_hash)
                 SELECT :email_hash
                 WHERE (
                     SELECT COUNT(*)
                     FROM password_reset_requests
                     WHERE email_hash = :email_hash
                       AND requested_at >= datetime('now', '-15 minutes')
                 ) < 3"
            );
            $statement->execute(['email_hash' => $emailHash]);
            $allowed = $statement->rowCount() === 1;
            $this->connection->commit();

            return $allowed;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function createPasswordResetToken(int $userId, string $tokenHash, string $expiresAt): void
    {
        $this->connection->beginTransaction();

        try {
            $deleteStatement = $this->connection->prepare(
                'DELETE FROM password_reset_tokens WHERE utilisateur_id = :utilisateur_id'
            );
            $deleteStatement->execute(['utilisateur_id' => $userId]);

            $insertStatement = $this->connection->prepare(
                'INSERT INTO password_reset_tokens (utilisateur_id, token_hash, expires_at)
                 VALUES (:utilisateur_id, :token_hash, :expires_at)'
            );
            $insertStatement->execute([
                'utilisateur_id' => $userId,
                'token_hash' => $tokenHash,
                'expires_at' => $expiresAt,
            ]);

            $this->connection->commit();
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function hasValidPasswordResetToken(string $tokenHash): bool
    {
        $statement = $this->connection->prepare(
            "SELECT 1
             FROM password_reset_tokens
             WHERE token_hash = :token_hash
               AND used_at IS NULL
               AND expires_at > CURRENT_TIMESTAMP
             LIMIT 1"
        );
        $statement->execute(['token_hash' => $tokenHash]);

        return $statement->fetchColumn() !== false;
    }

    public function completePasswordReset(string $tokenHash, string $passwordHash): bool
    {
        $this->connection->beginTransaction();

        try {
            $tokenStatement = $this->connection->prepare(
                "UPDATE password_reset_tokens
                 SET used_at = CURRENT_TIMESTAMP
                 WHERE token_hash = :token_hash
                   AND used_at IS NULL
                   AND expires_at > CURRENT_TIMESTAMP"
            );
            $tokenStatement->execute(['token_hash' => $tokenHash]);

            if ($tokenStatement->rowCount() !== 1) {
                $this->connection->rollBack();
                return false;
            }

            $passwordStatement = $this->connection->prepare(
                'UPDATE utilisateurs
                 SET password_hash = :password_hash
                 WHERE id = (
                     SELECT utilisateur_id
                     FROM password_reset_tokens
                     WHERE token_hash = :token_hash
                 )'
            );
            $passwordStatement->execute([
                'password_hash' => $passwordHash,
                'token_hash' => $tokenHash,
            ]);

            if ($passwordStatement->rowCount() !== 1) {
                throw new RuntimeException('Le compte lié au jeton de réinitialisation est introuvable.');
            }

            $this->connection->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

}
<?php

define('BASE_URL', 'http://localhost:8000');
define('DB_PATH', __DIR__ . '/../database/app.sqlite');

class Database
{
    private static ?Database $instance = null;
    private PDO $connection;

    private function __construct()
    {
        try {
            $directory = dirname(DB_PATH);
            if (!is_dir($directory)) {
                mkdir($directory, 0775, true);
            }

            $this->connection = new PDO('sqlite:' . DB_PATH);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->connection->exec('PRAGMA foreign_keys = ON');
            $this->migrateBookCoverNames();
        } catch (PDOException $e) {
            throw new RuntimeException('Erreur de connexion SQLite : ' . $e->getMessage());
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }

        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }

    private function migrateBookCoverNames(): void
    {
        $columns = $this->connection->query('PRAGMA table_info(livres)')->fetchAll();
        if ($columns === []) {
            return;
        }

        $columnNames = array_column($columns, 'name');
        $hasCoverName = in_array('couverture', $columnNames, true);
        $hasLegacyCoverPath = in_array('couverture_path', $columnNames, true);
        if (!$hasCoverName) {
            $this->connection->exec('ALTER TABLE livres ADD COLUMN couverture TEXT');
            $hasCoverName = true;
        }

        if ($hasLegacyCoverPath) {
            $this->connection->exec(
                "UPDATE livres
                 SET couverture = replace(couverture_path, '/images/livres/', '')
                 WHERE (couverture IS NULL OR length(couverture) = 0)
                   AND couverture_path IS NOT NULL AND length(couverture_path) > 0"
            );
        }

        $covers = [
            '1984' => '1984.jpg',
            'Dracula' => 'dracula.jpg',
            'Dune' => 'dune.jpg',
            'Flashlight' => 'flashlight.jpg',
            'Fondation' => 'Foundation.jpg',
            'La Peste' => 'lapeste.jpeg',
            'Le Hobbit' => 'lehobbit.png',
            'Le Petit Prince' => 'lepetitprince.jpg',
            'Voyage au centre de la Terre' => 'voyage.jpg',
            'L’Étranger' => 'letranger.jpg',
        ];
        $statement = $this->connection->prepare(
            'UPDATE livres SET couverture = :cover WHERE titre = :title AND (couverture IS NULL OR length(couverture) = 0)'
        );
        foreach ($covers as $title => $cover) {
            $statement->execute(['cover' => $cover, 'title' => $title]);
        }

        if ($hasLegacyCoverPath) {
            $this->connection->exec(
                'UPDATE livres SET couverture_path = couverture WHERE couverture IS NOT NULL'
            );
        }
    }
}

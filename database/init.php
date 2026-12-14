<?php

require_once __DIR__ . '/../config/database.php';

if (defined('DB_PATH') && file_exists(DB_PATH)) {
    if (!unlink(DB_PATH)) {
        throw new RuntimeException('Impossible de supprimer la base existante : ' . DB_PATH);
    }
}

$database = Database::getInstance()->getConnection();

$files = [
    'database/schema.sql' => __DIR__ . '/schema.sql',
    'database/seed.sql' => __DIR__ . '/seed.sql',
];

foreach ($files as $name => $path) {
    $sql = file_get_contents($path);

    if ($sql === false) {
        throw new RuntimeException('Impossible de lire ' . $name);
    }

    $database->exec($sql);
}

echo "Base SQLite initialisee : " . DB_PATH . PHP_EOL;
#!/usr/bin/env php
<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Core\Database;
use Dotenv\Dotenv;

$root = dirname(__DIR__);
if (is_file($root . '/.env')) {
    Dotenv::createImmutable($root)->safeLoad();
}

$pdo = Database::connection();

// Table de suivi des migrations
$pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS schema_migrations (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        migration VARCHAR(190) NOT NULL UNIQUE,
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

$applied = $pdo->query('SELECT migration FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
$appliedSet = array_flip($applied);

$migrationFiles = glob($root . '/database/migrations/*.sql') ?: [];
sort($migrationFiles);

foreach ($migrationFiles as $file) {
    $name = basename($file);
    if (isset($appliedSet[$name])) {
        echo "[SKIP] Migration déjà appliquée : {$name}\n";
        continue;
    }

    echo "[RUN ] Application migration : {$name}\n";
    $sql = file_get_contents($file);
    if ($sql === false) {
        throw new RuntimeException("Impossible de lire {$file}");
    }

    $pdo->exec($sql);

    $stmt = $pdo->prepare('INSERT INTO schema_migrations (migration) VALUES (:migration)');
    $stmt->execute(['migration' => $name]);
    echo "[ OK ] Migration appliquée : {$name}\n";
}

$seedFiles = glob($root . '/database/seeds/*.sql') ?: [];
sort($seedFiles);

foreach ($seedFiles as $file) {
    $name = basename($file);
    echo "[SEED] Exécution seed : {$name}\n";
    $sql = file_get_contents($file);
    if ($sql === false) {
        throw new RuntimeException("Impossible de lire {$file}");
    }
    $pdo->exec($sql);
    echo "[ OK ] Seed exécuté : {$name}\n";
}

echo "Base de données prête.\n";

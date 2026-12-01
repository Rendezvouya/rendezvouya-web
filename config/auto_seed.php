<?php

declare(strict_types=1);

/**
 * Auto-seeder exécuté au démarrage du conteneur Railway/Docker.
 * Si la table `users` n'existe pas encore dans la base MySQL cible,
 * importe automatiquement database.sql puis database_doctors_seed.sql.
 */
require_once __DIR__ . '/database.php';

try {
    $pdo = Database::getConnexion();
    $exists = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    if ($exists) {
        echo "[auto_seed] Tables already exist, skipping seed.\n";
        exit(0);
    }

    echo "[auto_seed] Fresh database detected — importing schema and 187 Tunisian doctors...\n";
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);

    foreach ([__DIR__ . '/../database.sql', __DIR__ . '/../database_doctors_seed.sql'] as $file) {
        if (!is_file($file)) {
            continue;
        }
        $sql = (string) file_get_contents($file);
        // Supprimer CREATE DATABASE / USE pour importer directement dans la base Railway (ex: `railway`)
        $sql = preg_replace('/^\s*CREATE\s+DATABASE\b.*?;/ims', '', $sql) ?? $sql;
        $sql = preg_replace('/^\s*USE\s+`?[^`;\s]+`?\s*;/im', '', $sql) ?? $sql;
        $pdo->exec($sql);
        echo "[auto_seed] Imported " . basename($file) . "\n";
    }
    echo "[auto_seed] Seed complete!\n";
} catch (Throwable $e) {
    fwrite(STDERR, "[auto_seed] Warning: " . $e->getMessage() . "\n");
}

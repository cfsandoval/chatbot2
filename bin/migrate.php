#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Ejecutor de migraciones SQL según DB_DRIVER (pgsql | mysql).
 * Uso: php bin/migrate.php
 */

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';

use TutorBot\Infrastructure\Config\EnvLoader;
use TutorBot\Infrastructure\Database\ConnectionFactory;

EnvLoader::load($rootPath);

$driver = strtolower(EnvLoader::get('DB_DRIVER', 'pgsql'));
$embeddingDim = EnvLoader::getInt('EMBEDDING_DIM', 768);
if ($embeddingDim <= 0 || $embeddingDim > 4096) {
    fwrite(STDERR, "[ERROR] EMBEDDING_DIM inválido: {$embeddingDim}\n");
    exit(1);
}

$migrationsDir = $rootPath . '/migrations/' . $driver;
if (!is_dir($migrationsDir)) {
    fwrite(STDERR, "[ERROR] No existe el directorio de migraciones: {$migrationsDir}\n");
    exit(1);
}

try {
    $pdo = ConnectionFactory::createFromEnv();

    if ($driver === 'pgsql') {
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS schema_migrations (
                version VARCHAR(150) PRIMARY KEY,
                applied_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
            )
        ');
    } else {
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS schema_migrations (
                version VARCHAR(150) PRIMARY KEY,
                applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ');
    }

    $applied = $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
    $appliedMap = array_flip($applied);

    $files = glob($migrationsDir . '/*.sql');
    sort($files);

    $executed = 0;
    foreach ($files as $file) {
        $basename = basename($file);
        // 000_create_role.sql es un script manual para DBA en producción
        if (str_starts_with($basename, '000_') || str_contains($basename, 'mariadb_vector')) {
            continue;
        }

        if (isset($appliedMap[$basename])) {
            echo "[SKIP] {$basename} (ya aplicada)\n";
            continue;
        }

        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException("No se pudo leer {$file}");
        }

        $sql = str_replace('{{EMBEDDING_DIM}}', (string) $embeddingDim, $sql);

        echo "[RUN] Aplicando {$basename} (EMBEDDING_DIM={$embeddingDim})...\n";
        $pdo->beginTransaction();
        try {
            $pdo->exec($sql);
            $stmt = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (:version)');
            $stmt->execute([':version' => $basename]);
            $pdo->commit();
            $executed++;
            echo "[OK] {$basename} aplicada.\n";
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    echo $executed === 0
        ? "No había migraciones pendientes.\n"
        : "Migraciones completadas ({$executed} aplicadas).\n";

    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "[ERROR] Falló la migración: " . $e->getMessage() . "\n");
    exit(1);
}

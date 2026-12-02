#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Script de diagnóstico de conexión a la base de datos.
 * Uso: php bin/check-db.php
 */

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';

use TutorBot\Infrastructure\Config\EnvLoader;
use TutorBot\Infrastructure\Database\ConnectionFactory;

EnvLoader::load($rootPath);

$info = ConnectionFactory::getConnectionInfo();
$driver = $info['driver'];
$host = $info['host'];
$port = $info['port'];
$dbName = $info['name'];
$user = $info['user'];

echo "=== Verificación de Base de Datos (TutorBot) ===\n";
echo "Driver : {$driver}\n";
echo "Host   : {$host}:{$port}\n";
echo "Base   : {$dbName}\n";
echo "Usuario: {$user}\n";
if ($driver === 'pgsql') {
    echo "SSLMode: {$info['sslmode']}\n";
}
echo "\n";

if (EnvLoader::get('DB_PASSWORD') === '' && EnvLoader::get('PGPASSWORD') === '' && EnvLoader::get('DATABASE_URL') === '') {
    fwrite(STDERR, "[AVISO] No se detectó contraseña de BD en .env (DB_PASSWORD / PGPASSWORD / DATABASE_URL).\n");
}

try {
    $start = microtime(true);
    $pdo = ConnectionFactory::createFromEnv();
    $elapsedMs = (int) round((microtime(true) - $start) * 1000);

    echo "[OK] Conexión PDO establecida en {$elapsedMs} ms.\n";

    if ($driver === 'pgsql') {
        $version = (string) $pdo->query('SELECT version()')->fetchColumn();
        echo "[OK] Servidor: {$version}\n";

        $hasVector = $pdo->query("SELECT 1 FROM pg_extension WHERE extname = 'vector'")->fetchColumn();
        if ($hasVector) {
            echo "[OK] Extensión 'vector' (pgvector) habilitada.\n";
        } else {
            echo "[AVISO] La extensión 'vector' aún no está habilitada. Ejecuta: php bin/migrate.php\n";
        }
    } else {
        $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        echo "[OK] Servidor: {$version}\n";
    }

    exit(0);
} catch (Throwable $e) {
    $msg = $e->getMessage();
    fwrite(STDERR, "[ERROR] No se pudo conectar a la base de datos.\n");
    fwrite(STDERR, "Detalle: {$msg}\n\n");

    if ($driver === 'pgsql') {
        $lower = strtolower($msg);
        $isNetworkIssue = str_contains($lower, 'could not translate host name')
            || str_contains($lower, 'network is unreachable')
            || str_contains($lower, 'connection timed out')
            || str_contains($lower, 'timeout expired')
            || str_contains($lower, 'no route to host')
            || str_contains($lower, 'connection refused')
            || str_contains($lower, '10060')
            || str_contains($lower, '10051')
            || str_contains($lower, '11001');

        if ($isNetworkIssue) {
            fwrite(STDERR, "Sugerencia para Supabase (red sin soporte IPv6):\n");
            fwrite(STDERR, "  El host directo de Supabase (db.<ref>.supabase.co) resuelve a IPv6.\n");
            fwrite(STDERR, "  En el panel de Supabase -> Connect -> Connection String, copia los datos\n");
            fwrite(STDERR, "  del 'Session pooler' (otro DB_HOST IPv4 y usuario con formato postgres.<ref>)\n");
            fwrite(STDERR, "  y actualízalos en tu archivo .env.\n");
        }
    }

    exit(1);
}

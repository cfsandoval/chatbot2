#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Crea o inicializa un usuario administrador en la base de datos.
 * Uso: php bin/create-admin.php <email> <nombre> <password>
 */

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';

use TutorBot\Infrastructure\Config\EnvLoader;
use TutorBot\Infrastructure\Database\ConnectionFactory;
use TutorBot\Infrastructure\Database\PgSql\PgSqlAdminRepository;

EnvLoader::load($rootPath);

if ($argc < 4) {
    fwrite(STDERR, "Uso: php bin/create-admin.php <email> <nombre> <password>\n");
    exit(1);
}

$email = trim((string) $argv[1]);
$name = trim((string) $argv[2]);
$password = (string) $argv[3];

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "[ERROR] Correo electrónico inválido.\n");
    exit(1);
}

if (strlen($password) < 8) {
    fwrite(STDERR, "[ERROR] La contraseña debe tener al menos 8 caracteres.\n");
    exit(1);
}

try {
    $pdo = ConnectionFactory::createFromEnv();
    $repo = new PgSqlAdminRepository($pdo);

    if ($repo->findByEmail($email) !== null) {
        fwrite(STDERR, "[AVISO] Ya existe un administrador con el correo {$email}.\n");
        exit(1);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $admin = $repo->create($email, $name, $hash);
    echo "[OK] Administrador creado: {$admin->email} (ID: {$admin->id})\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "[ERROR] No se pudo crear el administrador: " . $e->getMessage() . "\n");
    exit(1);
}

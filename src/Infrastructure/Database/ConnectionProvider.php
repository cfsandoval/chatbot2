<?php

declare(strict_types=1);

namespace TutorBot\Infrastructure\Database;

use PDO;

/**
 * Proveedor perezoso (lazy) de PDO para no abrir conexión a BD en rutas que no la requieren.
 */
final class ConnectionProvider
{
    private ?PDO $pdo = null;

    public function get(): PDO
    {
        if ($this->pdo === null) {
            $this->pdo = ConnectionFactory::createFromEnv();
        }

        return $this->pdo;
    }
}

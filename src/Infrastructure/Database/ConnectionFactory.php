<?php

declare(strict_types=1);

namespace TutorBot\Infrastructure\Database;

use InvalidArgumentException;
use PDO;
use TutorBot\Infrastructure\Config\EnvLoader;

/**
 * Fábrica de conexiones PDO a partir de las variables de entorno.
 * Soporta variables DB_*, DATABASE_URL (formato postgresql://...) y variables PG* de Railway.
 */
final class ConnectionFactory
{
    /**
     * Resuelve los parámetros de conexión sin exponer la contraseña.
     *
     * @return array{driver: string, host: string, port: string, name: string, user: string, sslmode: string}
     */
    public static function getConnectionInfo(): array
    {
        $config = self::resolveConfig();
        unset($config['password']);

        return $config;
    }

    /**
     * Crea una instancia PDO configurada con consultas preparadas nativas y excepciones.
     */
    public static function createFromEnv(): PDO
    {
        $cfg = self::resolveConfig();

        if ($cfg['host'] === '') {
            throw new InvalidArgumentException('Falta configurar DB_HOST, DATABASE_URL o PGHOST en el entorno.');
        }

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 10,
        ];

        if ($cfg['driver'] === 'pgsql') {
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
                $cfg['host'],
                $cfg['port'],
                $cfg['name'],
                $cfg['sslmode']
            );

            return new PDO($dsn, $cfg['user'], $cfg['password'], $options);
        }

        if ($cfg['driver'] === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $cfg['host'],
                $cfg['port'],
                $cfg['name']
            );

            return new PDO($dsn, $cfg['user'], $cfg['password'], $options);
        }

        throw new InvalidArgumentException("Driver de base de datos no soportado: {$cfg['driver']}");
    }

    /**
     * @return array{driver: string, host: string, port: string, name: string, user: string, password: string, sslmode: string}
     */
    private static function resolveConfig(): array
    {
        $databaseUrl = EnvLoader::get('DATABASE_URL');
        if ($databaseUrl !== '' && EnvLoader::get('DB_HOST') === '') {
            $parsed = parse_url($databaseUrl);
            if ($parsed === false || !isset($parsed['host'])) {
                throw new InvalidArgumentException('DATABASE_URL tiene un formato inválido.');
            }

            $scheme = strtolower((string) ($parsed['scheme'] ?? 'pgsql'));
            $driver = ($scheme === 'postgres' || $scheme === 'postgresql') ? 'pgsql' : $scheme;
            $host = (string) $parsed['host'];
            $port = (string) ($parsed['port'] ?? ($driver === 'mysql' ? '3306' : '5432'));
            $name = ltrim((string) ($parsed['path'] ?? '/postgres'), '/');
            $user = isset($parsed['user']) ? urldecode((string) $parsed['user']) : 'postgres';
            $password = isset($parsed['pass']) ? urldecode((string) $parsed['pass']) : '';

            $sslMode = EnvLoader::get('DB_SSLMODE');
            if ($sslMode === '') {
                $sslMode = self::defaultSslMode($host);
            }

            return [
                'driver' => $driver,
                'host' => $host,
                'port' => $port,
                'name' => $name !== '' ? $name : 'postgres',
                'user' => $user,
                'password' => $password,
                'sslmode' => $sslMode,
            ];
        }

        $driver = strtolower(EnvLoader::get('DB_DRIVER', 'pgsql'));
        $host = EnvLoader::get('DB_HOST', EnvLoader::get('PGHOST'));
        $port = EnvLoader::get('DB_PORT', EnvLoader::get('PGPORT', $driver === 'mysql' ? '3306' : '5432'));
        $name = EnvLoader::get('DB_NAME', EnvLoader::get('PGDATABASE', $driver === 'mysql' ? 'tutorbot' : 'postgres'));
        $user = EnvLoader::get('DB_USER', EnvLoader::get('PGUSER', $driver === 'mysql' ? 'root' : 'postgres'));
        $password = EnvLoader::get('DB_PASSWORD', EnvLoader::get('PGPASSWORD'));
        $sslMode = EnvLoader::get('DB_SSLMODE');
        if ($sslMode === '') {
            $sslMode = self::defaultSslMode($host);
        }

        return [
            'driver' => $driver,
            'host' => $host,
            'port' => $port,
            'name' => $name,
            'user' => $user,
            'password' => $password,
            'sslmode' => $sslMode,
        ];
    }

    private static function defaultSslMode(string $host): string
    {
        $lower = strtolower($host);
        if (
            $lower === 'localhost'
            || $lower === '127.0.0.1'
            || str_ends_with($lower, '.railway.internal')
        ) {
            return 'prefer';
        }

        return 'require';
    }
}

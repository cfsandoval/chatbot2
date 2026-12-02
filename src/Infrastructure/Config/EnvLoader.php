<?php

declare(strict_types=1);

namespace TutorBot\Infrastructure\Config;

use Dotenv\Dotenv;

/**
 * Carga y lectura segura de variables de entorno desde .env.
 */
final class EnvLoader
{
    private static bool $loaded = false;

    /**
     * Carga el archivo .env desde la raíz del proyecto si existe.
     */
    public static function load(string $rootPath): void
    {
        if (self::$loaded) {
            return;
        }

        if (is_file($rootPath . DIRECTORY_SEPARATOR . '.env')) {
            $dotenv = Dotenv::createImmutable($rootPath);
            $dotenv->safeLoad();
        }

        self::$loaded = true;
    }

    /**
     * Obtiene una variable de entorno como cadena o devuelve el valor por defecto.
     */
    public static function get(string $key, string $default = ''): string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($value === false || $value === null || $value === '') {
            return $default;
        }

        return (string) $value;
    }

    /**
     * Obtiene una variable de entorno como entero positivo.
     */
    public static function getInt(string $key, int $default): int
    {
        $raw = self::get($key);
        if ($raw === '' || !is_numeric($raw)) {
            return $default;
        }

        return (int) $raw;
    }

    /**
     * Obtiene una variable de entorno como booleano.
     */
    public static function getBool(string $key, bool $default = false): bool
    {
        $raw = strtolower(trim(self::get($key)));
        if ($raw === '') {
            return $default;
        }

        return in_array($raw, ['1', 'true', 'yes', 'on'], true);
    }
}

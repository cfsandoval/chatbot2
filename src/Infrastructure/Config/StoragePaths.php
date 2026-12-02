<?php

declare(strict_types=1);

namespace TutorBot\Infrastructure\Config;

/**
 * Resuelve rutas de almacenamiento fuera del document root.
 * En entornos serverless de solo lectura (p. ej. Vercel), usa automáticamente el directorio temporal del sistema.
 */
final class StoragePaths
{
    public static function uploadsDir(string $rootPath): string
    {
        return self::resolveDir($rootPath . '/storage/uploads', 'uploads');
    }

    public static function logsDir(string $rootPath): string
    {
        return self::resolveDir($rootPath . '/storage/logs', 'logs');
    }

    public static function isReadOnlyRoot(): bool
    {
        return EnvLoader::get('VERCEL') !== '' || EnvLoader::get('VERCEL_ENV') !== '';
    }

    private static function resolveDir(string $preferredPath, string $subDir): string
    {
        if (!self::isReadOnlyRoot() && is_dir($preferredPath) && is_writable($preferredPath)) {
            return $preferredPath;
        }

        $tmpBase = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'tutorbot' . DIRECTORY_SEPARATOR . $subDir;
        if (!is_dir($tmpBase)) {
            @mkdir($tmpBase, 0775, true);
        }

        return $tmpBase;
    }
}

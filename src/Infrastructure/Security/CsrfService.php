<?php

declare(strict_types=1);

namespace TutorBot\Infrastructure\Security;

/**
 * Generación y validación de tokens CSRF por sesión.
 */
final class CsrfService
{
    private const SESSION_KEY = '_csrf_token';

    public function getToken(): string
    {
        SessionManager::start();
        if (empty($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    public function validateToken(?string $token): bool
    {
        SessionManager::start();
        $expected = $_SESSION[self::SESSION_KEY] ?? '';
        if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }

    public function rotateToken(): string
    {
        SessionManager::start();
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));

        return $_SESSION[self::SESSION_KEY];
    }
}

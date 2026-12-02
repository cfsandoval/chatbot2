<?php

declare(strict_types=1);

namespace TutorBot\Application\Auth;

use DateTimeImmutable;
use TutorBot\Domain\Model\Admin;
use TutorBot\Domain\Repository\AdminRepositoryInterface;
use TutorBot\Infrastructure\Config\EnvLoader;
use TutorBot\Infrastructure\Security\CsrfService;
use TutorBot\Infrastructure\Security\SessionManager;

/**
 * Servicio de autenticación de administradores con protección contra fuerza bruta.
 */
final class AuthService
{
    private const SESSION_ADMIN_ID = 'admin_id';
    private const SESSION_ADMIN_NAME = 'admin_name';
    private const SESSION_ADMIN_EMAIL = 'admin_email';

    public function __construct(
        private readonly AdminRepositoryInterface $admins,
        private readonly CsrfService $csrf,
    ) {
    }

    /**
     * @return array{ok: bool, error?: string, admin?: Admin}
     */
    public function attemptLogin(string $email, string $password): array
    {
        SessionManager::start();
        $email = trim($email);

        if ($email === '' || $password === '') {
            return ['ok' => false, 'error' => 'Ingresa tu correo y contraseña.'];
        }

        $admin = $this->admins->findByEmail($email);
        if ($admin === null) {
            return ['ok' => false, 'error' => 'Credenciales inválidas.'];
        }

        if ($admin->lockedUntil !== null) {
            $lockedUntil = new DateTimeImmutable($admin->lockedUntil);
            $now = new DateTimeImmutable('now');
            if ($lockedUntil > $now) {
                $minutes = max(1, (int) ceil(($lockedUntil->getTimestamp() - $now->getTimestamp()) / 60));

                return [
                    'ok' => false,
                    'error' => "Cuenta bloqueada temporalmente por intentos fallidos. Intenta de nuevo en {$minutes} min.",
                ];
            }
        }

        if (!password_verify($password, $admin->passwordHash)) {
            $maxAttempts = EnvLoader::getInt('LOGIN_MAX_ATTEMPTS', 5);
            $lockoutMinutes = EnvLoader::getInt('LOGIN_LOCKOUT_MINUTES', 15);
            $this->admins->recordFailedAttempt((int) $admin->id, $maxAttempts, $lockoutMinutes);

            return ['ok' => false, 'error' => 'Credenciales inválidas.'];
        }

        $this->admins->recordSuccessfulLogin((int) $admin->id);
        SessionManager::regenerate();
        $_SESSION[self::SESSION_ADMIN_ID] = $admin->id;
        $_SESSION[self::SESSION_ADMIN_NAME] = $admin->name;
        $_SESSION[self::SESSION_ADMIN_EMAIL] = $admin->email;
        $this->csrf->rotateToken();

        return ['ok' => true, 'admin' => $admin];
    }

    public function currentAdminId(): ?int
    {
        SessionManager::start();
        $id = $_SESSION[self::SESSION_ADMIN_ID] ?? null;

        return is_int($id) ? $id : (is_numeric($id) ? (int) $id : null);
    }

    public function currentAdminName(): string
    {
        SessionManager::start();

        return (string) ($_SESSION[self::SESSION_ADMIN_NAME] ?? 'Administrador');
    }

    public function logout(): void
    {
        SessionManager::start();
        SessionManager::destroy();
    }
}

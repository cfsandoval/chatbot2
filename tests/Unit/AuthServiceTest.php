<?php

declare(strict_types=1);

namespace TutorBot\Tests\Unit;

use PHPUnit\Framework\TestCase;
use TutorBot\Application\Auth\AuthService;
use TutorBot\Domain\Model\Admin;
use TutorBot\Domain\Repository\AdminRepositoryInterface;
use TutorBot\Infrastructure\Security\CsrfService;

final class AuthServiceTest extends TestCase
{
    public function testLocksAccountAfterMaxFailedAttempts(): void
    {
        $repo = new InMemoryAdminRepository();
        $repo->create('admin@example.edu', 'Admin', password_hash('ClaveSegura123', PASSWORD_DEFAULT));

        $service = new AuthService($repo, new CsrfService());

        for ($i = 0; $i < 5; $i++) {
            $res = $service->attemptLogin('admin@example.edu', 'incorrecta');
            self::assertFalse($res['ok']);
        }

        // Incluso con la clave correcta debe seguir bloqueado
        $locked = $service->attemptLogin('admin@example.edu', 'ClaveSegura123');
        self::assertFalse($locked['ok']);
        self::assertStringContainsString('bloqueada', (string) ($locked['error'] ?? ''));
    }
}

final class InMemoryAdminRepository implements AdminRepositoryInterface
{
    /** @var array<int, Admin> */
    private array $items = [];
    private int $nextId = 1;

    public function findByEmail(string $email): ?Admin
    {
        foreach ($this->items as $admin) {
            if (strtolower($admin->email) === strtolower($email)) {
                return $admin;
            }
        }

        return null;
    }

    public function findById(int $id): ?Admin
    {
        return $this->items[$id] ?? null;
    }

    public function create(string $email, string $name, string $passwordHash): Admin
    {
        $id = $this->nextId++;
        $admin = new Admin($id, $email, $name, $passwordHash);
        $this->items[$id] = $admin;

        return $admin;
    }

    public function recordFailedAttempt(int $adminId, int $maxAttempts, int $lockoutMinutes): void
    {
        $admin = $this->items[$adminId];
        $attempts = $admin->failedAttempts + 1;
        $lockedUntil = $attempts >= $maxAttempts
            ? gmdate('Y-m-d H:i:sP', time() + ($lockoutMinutes * 60))
            : $admin->lockedUntil;

        $this->items[$adminId] = new Admin(
            $admin->id,
            $admin->email,
            $admin->name,
            $admin->passwordHash,
            $attempts,
            $lockedUntil,
            $admin->lastLoginAt
        );
    }

    public function recordSuccessfulLogin(int $adminId): void
    {
        $admin = $this->items[$adminId];
        $this->items[$adminId] = new Admin(
            $admin->id,
            $admin->email,
            $admin->name,
            $admin->passwordHash,
            0,
            null,
            gmdate('Y-m-d H:i:sP')
        );
    }
}

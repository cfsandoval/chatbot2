<?php

declare(strict_types=1);

namespace TutorBot\Domain\Repository;

use TutorBot\Domain\Model\Admin;

/**
 * Contrato de persistencia para administradores.
 */
interface AdminRepositoryInterface
{
    public function findByEmail(string $email): ?Admin;

    public function findById(int $id): ?Admin;

    public function create(string $email, string $name, string $passwordHash): Admin;

    public function recordFailedAttempt(int $adminId, int $maxAttempts, int $lockoutMinutes): void;

    public function recordSuccessfulLogin(int $adminId): void;
}

<?php

declare(strict_types=1);

namespace TutorBot\Domain\Model;

/**
 * Entidad de usuario administrador del panel de TutorBot.
 */
final class Admin
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $email,
        public readonly string $name,
        public readonly string $passwordHash,
        public readonly int $failedAttempts = 0,
        public readonly ?string $lockedUntil = null,
        public readonly ?string $lastLoginAt = null,
        public readonly ?string $createdAt = null,
        public readonly ?string $updatedAt = null,
    ) {
    }
}

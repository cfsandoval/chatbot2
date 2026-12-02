<?php

declare(strict_types=1);

namespace TutorBot\Infrastructure\Database\PgSql;

use TutorBot\Domain\Model\Admin;
use TutorBot\Domain\Repository\AdminRepositoryInterface;
use TutorBot\Infrastructure\Database\ConnectionProvider;

/**
 * Repositorio de administradores sobre PostgreSQL (PDO).
 */
final class PgSqlAdminRepository implements AdminRepositoryInterface
{
    public function __construct(private readonly ConnectionProvider $db)
    {
    }

    public function findByEmail(string $email): ?Admin
    {
        $stmt = $this->db->get()->prepare('SELECT * FROM admins WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $stmt->execute([':email' => trim($email)]);
        $row = $stmt->fetch();

        return $row ? $this->mapRow($row) : null;
    }

    public function findById(int $id): ?Admin
    {
        $stmt = $this->db->get()->prepare('SELECT * FROM admins WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->mapRow($row) : null;
    }

    public function create(string $email, string $name, string $passwordHash): Admin
    {
        $stmt = $this->db->get()->prepare('
            INSERT INTO admins (email, name, password_hash)
            VALUES (:email, :name, :password_hash)
            RETURNING *
        ');
        $stmt->execute([
            ':email' => strtolower(trim($email)),
            ':name' => trim($name),
            ':password_hash' => $passwordHash,
        ]);

        return $this->mapRow($stmt->fetch());
    }

    public function recordFailedAttempt(int $adminId, int $maxAttempts, int $lockoutMinutes): void
    {
        $stmt = $this->db->get()->prepare("
            UPDATE admins
            SET failed_attempts = failed_attempts + 1,
                locked_until = CASE
                    WHEN failed_attempts + 1 >= :max_attempts
                        THEN NOW() + (:lockout_minutes || ' minutes')::interval
                    ELSE locked_until
                END,
                updated_at = NOW()
            WHERE id = :id
        ");
        $stmt->execute([
            ':max_attempts' => $maxAttempts,
            ':lockout_minutes' => $lockoutMinutes,
            ':id' => $adminId,
        ]);
    }

    public function recordSuccessfulLogin(int $adminId): void
    {
        $stmt = $this->db->get()->prepare('
            UPDATE admins
            SET failed_attempts = 0,
                locked_until = NULL,
                last_login_at = NOW(),
                updated_at = NOW()
            WHERE id = :id
        ');
        $stmt->execute([':id' => $adminId]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapRow(array $row): Admin
    {
        return new Admin(
            id: (int) $row['id'],
            email: (string) $row['email'],
            name: (string) $row['name'],
            passwordHash: (string) $row['password_hash'],
            failedAttempts: (int) $row['failed_attempts'],
            lockedUntil: $row['locked_until'] !== null ? (string) $row['locked_until'] : null,
            lastLoginAt: $row['last_login_at'] !== null ? (string) $row['last_login_at'] : null,
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }
}

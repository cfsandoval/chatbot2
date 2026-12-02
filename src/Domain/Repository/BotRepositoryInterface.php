<?php

declare(strict_types=1);

namespace TutorBot\Domain\Repository;

use TutorBot\Domain\Model\Bot;

/**
 * Contrato de persistencia para chatbots-tutor y sus cursos Moodle asociados.
 */
interface BotRepositoryInterface
{
    /**
     * @return Bot[]
     */
    public function findAll(): array;

    public function findById(int $id): ?Bot;

    public function findBySlug(string $slug): ?Bot;

    public function create(Bot $bot): Bot;

    public function update(Bot $bot): Bot;

    public function delete(int $id): void;
}

<?php

declare(strict_types=1);

namespace TutorBot\Domain\Model;

/**
 * Entidad de chatbot-tutor con su configuración pedagógica, RAG y visual.
 */
final class Bot
{
    /**
     * @param array<int, array{moodle_course_id: string, course_name: string}> $courses
     */
    public function __construct(
        public readonly ?int $id,
        public readonly string $slug,
        public readonly string $name,
        public readonly ?string $description,
        public readonly ?string $avatarUrl,
        public readonly string $welcomeMessage,
        public readonly string $noAnswerMessage,
        public readonly string $language,
        public readonly string $tone,
        public readonly ?string $pedagogicalInstructions,
        public readonly string $tutorMode,
        public readonly float $similarityThreshold,
        public readonly int $topK,
        public readonly float $temperature,
        public readonly int $dailyMessageLimit,
        public readonly string $primaryColor,
        public readonly string $widgetPosition,
        public readonly bool $isActive,
        public readonly array $courses = [],
        public readonly ?string $createdAt = null,
        public readonly ?string $updatedAt = null,
    ) {
    }
}

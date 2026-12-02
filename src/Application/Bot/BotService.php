<?php

declare(strict_types=1);

namespace TutorBot\Application\Bot;

use InvalidArgumentException;
use TutorBot\Domain\Model\Bot;
use TutorBot\Domain\Repository\BotRepositoryInterface;

/**
 * Casos de uso para crear, validar, actualizar y eliminar chatbots-tutor.
 */
final class BotService
{
    public function __construct(private readonly BotRepositoryInterface $bots)
    {
    }

    /**
     * @return Bot[]
     */
    public function listAll(): array
    {
        return $this->bots->findAll();
    }

    public function getById(int $id): ?Bot
    {
        return $this->bots->findById($id);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function createFromInput(array $input): Bot
    {
        $bot = $this->buildValidatedBot(null, $input);

        return $this->bots->create($bot);
    }

    /**
     * @param array<string, mixed> $input
     */
    public function updateFromInput(int $id, array $input): Bot
    {
        if ($this->bots->findById($id) === null) {
            throw new InvalidArgumentException('El chatbot solicitado no existe.');
        }

        $bot = $this->buildValidatedBot($id, $input);

        return $this->bots->update($bot);
    }

    public function delete(int $id): void
    {
        $this->bots->delete($id);
    }

    /**
     * @param array<string, mixed> $input
     */
    private function buildValidatedBot(?int $id, array $input): Bot
    {
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('El nombre del chatbot es obligatorio.');
        }

        $rawSlug = trim((string) ($input['slug'] ?? ''));
        $slug = $this->normalizeSlug($rawSlug !== '' ? $rawSlug : $name);
        if ($slug === '') {
            throw new InvalidArgumentException('El identificador (slug) no es válido.');
        }

        $existing = $this->bots->findBySlug($slug);
        if ($existing !== null && $existing->id !== $id) {
            throw new InvalidArgumentException("Ya existe otro chatbot con el slug '{$slug}'.");
        }

        $tutorMode = (string) ($input['tutor_mode'] ?? 'direct');
        if (!in_array($tutorMode, ['direct', 'socratic'], true)) {
            $tutorMode = 'direct';
        }

        $widgetPosition = (string) ($input['widget_position'] ?? 'bottom-right');
        if (!in_array($widgetPosition, ['bottom-right', 'bottom-left'], true)) {
            $widgetPosition = 'bottom-right';
        }

        $threshold = max(0.0, min(1.0, (float) ($input['similarity_threshold'] ?? 0.65)));
        $topK = max(1, min(20, (int) ($input['top_k'] ?? 5)));
        $temperature = max(0.0, min(1.0, (float) ($input['temperature'] ?? 0.2)));
        $dailyLimit = max(1, min(10000, (int) ($input['daily_message_limit'] ?? 50)));

        $primaryColor = trim((string) ($input['primary_color'] ?? '#1d4ed8'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $primaryColor)) {
            $primaryColor = '#1d4ed8';
        }

        $courses = $this->parseCoursesText((string) ($input['moodle_courses_text'] ?? ''));

        $welcome = trim((string) ($input['welcome_message'] ?? ''));
        if ($welcome === '') {
            $welcome = '¡Hola! Soy tu tutor virtual. Pregúntame sobre los materiales del curso.';
        }

        $noAnswer = trim((string) ($input['no_answer_message'] ?? ''));
        if ($noAnswer === '') {
            $noAnswer = 'No encuentro esa información en los materiales del curso disponibles en mi base de conocimientos.';
        }

        return new Bot(
            id: $id,
            slug: $slug,
            name: $name,
            description: $this->nullIfEmpty((string) ($input['description'] ?? '')),
            avatarUrl: $this->nullIfEmpty((string) ($input['avatar_url'] ?? '')),
            welcomeMessage: $welcome,
            noAnswerMessage: $noAnswer,
            language: trim((string) ($input['language'] ?? 'es')) ?: 'es',
            tone: trim((string) ($input['tone'] ?? 'cercano, claro y académico')) ?: 'cercano, claro y académico',
            pedagogicalInstructions: $this->nullIfEmpty((string) ($input['pedagogical_instructions'] ?? '')),
            tutorMode: $tutorMode,
            similarityThreshold: $threshold,
            topK: $topK,
            temperature: $temperature,
            dailyMessageLimit: $dailyLimit,
            primaryColor: $primaryColor,
            widgetPosition: $widgetPosition,
            isActive: isset($input['is_active']) && ($input['is_active'] === '1' || $input['is_active'] === true || $input['is_active'] === 'on'),
            courses: $courses,
        );
    }

    private function normalizeSlug(string $value): string
    {
        $value = mb_strtolower($value, 'UTF-8');
        $value = strtr($value, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'ü' => 'u', 'ñ' => 'n', 'à' => 'a', 'è' => 'e', 'ì' => 'i',
            'ò' => 'o', 'ù' => 'u', 'ç' => 'c',
        ]);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';

        return trim($slug, '-');
    }

    /**
     * Formato de entrada por línea: "ID_CURSO | Nombre del curso" o solo "ID_CURSO".
     *
     * @return array<int, array{moodle_course_id: string, course_name: string}>
     */
    private function parseCoursesText(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $courses = [];
        $seen = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $parts = explode('|', $line, 2);
            $courseId = trim($parts[0]);
            if ($courseId === '' || isset($seen[$courseId])) {
                continue;
            }
            $seen[$courseId] = true;
            $courses[] = [
                'moodle_course_id' => $courseId,
                'course_name' => isset($parts[1]) ? trim($parts[1]) : '',
            ];
        }

        return $courses;
    }

    private function nullIfEmpty(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}

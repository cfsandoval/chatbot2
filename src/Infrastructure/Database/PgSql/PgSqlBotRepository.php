<?php

declare(strict_types=1);

namespace TutorBot\Infrastructure\Database\PgSql;

use Throwable;
use TutorBot\Domain\Model\Bot;
use TutorBot\Domain\Repository\BotRepositoryInterface;
use TutorBot\Infrastructure\Database\ConnectionProvider;

/**
 * Repositorio de chatbots-tutor y cursos Moodle asociados sobre PostgreSQL.
 */
final class PgSqlBotRepository implements BotRepositoryInterface
{
    public function __construct(private readonly ConnectionProvider $db)
    {
    }

    /**
     * @return Bot[]
     */
    public function findAll(): array
    {
        $rows = $this->db->get()->query('SELECT * FROM bots ORDER BY id DESC')->fetchAll();
        if ($rows === []) {
            return [];
        }

        $coursesByBot = $this->fetchCoursesGrouped();
        $bots = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $bots[] = $this->mapRow($row, $coursesByBot[$id] ?? []);
        }

        return $bots;
    }

    public function findById(int $id): ?Bot
    {
        $stmt = $this->db->get()->prepare('SELECT * FROM bots WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        return $this->mapRow($row, $this->fetchCoursesForBot($id));
    }

    public function findBySlug(string $slug): ?Bot
    {
        $stmt = $this->db->get()->prepare('SELECT * FROM bots WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        return $this->mapRow($row, $this->fetchCoursesForBot((int) $row['id']));
    }

    public function create(Bot $bot): Bot
    {
        $pdo = $this->db->get();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('
                INSERT INTO bots (
                    slug, name, description, avatar_url, welcome_message, no_answer_message,
                    language, tone, pedagogical_instructions, tutor_mode, similarity_threshold,
                    top_k, temperature, daily_message_limit, primary_color, widget_position, is_active
                ) VALUES (
                    :slug, :name, :description, :avatar_url, :welcome_message, :no_answer_message,
                    :language, :tone, :pedagogical_instructions, :tutor_mode, :similarity_threshold,
                    :top_k, :temperature, :daily_message_limit, :primary_color, :widget_position, :is_active
                )
                RETURNING *
            ');
            $stmt->execute($this->bindParams($bot));
            $row = $stmt->fetch();
            $botId = (int) $row['id'];

            $this->syncCourses($botId, $bot->courses);
            $pdo->commit();

            return $this->mapRow($row, $bot->courses);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function update(Bot $bot): Bot
    {
        $pdo = $this->db->get();
        $pdo->beginTransaction();
        try {
            $params = $this->bindParams($bot);
            $params[':id'] = $bot->id;

            $stmt = $pdo->prepare('
                UPDATE bots SET
                    slug = :slug,
                    name = :name,
                    description = :description,
                    avatar_url = :avatar_url,
                    welcome_message = :welcome_message,
                    no_answer_message = :no_answer_message,
                    language = :language,
                    tone = :tone,
                    pedagogical_instructions = :pedagogical_instructions,
                    tutor_mode = :tutor_mode,
                    similarity_threshold = :similarity_threshold,
                    top_k = :top_k,
                    temperature = :temperature,
                    daily_message_limit = :daily_message_limit,
                    primary_color = :primary_color,
                    widget_position = :widget_position,
                    is_active = :is_active,
                    updated_at = NOW()
                WHERE id = :id
                RETURNING *
            ');
            $stmt->execute($params);
            $row = $stmt->fetch();

            $this->syncCourses((int) $bot->id, $bot->courses);
            $pdo->commit();

            return $this->mapRow($row, $bot->courses);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->get()->prepare('DELETE FROM bots WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * @return array<string, mixed>
     */
    private function bindParams(Bot $bot): array
    {
        return [
            ':slug' => $bot->slug,
            ':name' => $bot->name,
            ':description' => $bot->description,
            ':avatar_url' => $bot->avatarUrl,
            ':welcome_message' => $bot->welcomeMessage,
            ':no_answer_message' => $bot->noAnswerMessage,
            ':language' => $bot->language,
            ':tone' => $bot->tone,
            ':pedagogical_instructions' => $bot->pedagogicalInstructions,
            ':tutor_mode' => $bot->tutorMode,
            ':similarity_threshold' => $bot->similarityThreshold,
            ':top_k' => $bot->topK,
            ':temperature' => $bot->temperature,
            ':daily_message_limit' => $bot->dailyMessageLimit,
            ':primary_color' => $bot->primaryColor,
            ':widget_position' => $bot->widgetPosition,
            ':is_active' => $bot->isActive ? 'true' : 'false',
        ];
    }

    /**
     * @param array<int, array{moodle_course_id: string, course_name: string}> $courses
     */
    private function syncCourses(int $botId, array $courses): void
    {
        $pdo = $this->db->get();
        $del = $pdo->prepare('DELETE FROM bot_courses WHERE bot_id = :bot_id');
        $del->execute([':bot_id' => $botId]);

        if ($courses === []) {
            return;
        }

        $ins = $pdo->prepare('
            INSERT INTO bot_courses (bot_id, moodle_course_id, course_name)
            VALUES (:bot_id, :moodle_course_id, :course_name)
            ON CONFLICT (bot_id, moodle_course_id) DO UPDATE SET course_name = EXCLUDED.course_name
        ');
        foreach ($courses as $course) {
            $ins->execute([
                ':bot_id' => $botId,
                ':moodle_course_id' => $course['moodle_course_id'],
                ':course_name' => $course['course_name'],
            ]);
        }
    }

    /**
     * @return array<int, array{moodle_course_id: string, course_name: string}>
     */
    private function fetchCoursesForBot(int $botId): array
    {
        $stmt = $this->db->get()->prepare('SELECT moodle_course_id, course_name FROM bot_courses WHERE bot_id = :bot_id ORDER BY id ASC');
        $stmt->execute([':bot_id' => $botId]);

        return array_map(static fn (array $r): array => [
            'moodle_course_id' => (string) $r['moodle_course_id'],
            'course_name' => (string) ($r['course_name'] ?? ''),
        ], $stmt->fetchAll());
    }

    /**
     * @return array<int, array<int, array{moodle_course_id: string, course_name: string}>>
     */
    private function fetchCoursesGrouped(): array
    {
        $rows = $this->db->get()->query('SELECT bot_id, moodle_course_id, course_name FROM bot_courses ORDER BY id ASC')->fetchAll();
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['bot_id']][] = [
                'moodle_course_id' => (string) $row['moodle_course_id'],
                'course_name' => (string) ($row['course_name'] ?? ''),
            ];
        }

        return $grouped;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, array{moodle_course_id: string, course_name: string}> $courses
     */
    private function mapRow(array $row, array $courses): Bot
    {
        return new Bot(
            id: (int) $row['id'],
            slug: (string) $row['slug'],
            name: (string) $row['name'],
            description: $row['description'] !== null ? (string) $row['description'] : null,
            avatarUrl: $row['avatar_url'] !== null ? (string) $row['avatar_url'] : null,
            welcomeMessage: (string) $row['welcome_message'],
            noAnswerMessage: (string) $row['no_answer_message'],
            language: (string) $row['language'],
            tone: (string) $row['tone'],
            pedagogicalInstructions: $row['pedagogical_instructions'] !== null ? (string) $row['pedagogical_instructions'] : null,
            tutorMode: (string) $row['tutor_mode'],
            similarityThreshold: (float) $row['similarity_threshold'],
            topK: (int) $row['top_k'],
            temperature: (float) $row['temperature'],
            dailyMessageLimit: (int) $row['daily_message_limit'],
            primaryColor: (string) $row['primary_color'],
            widgetPosition: (string) $row['widget_position'],
            isActive: filter_var($row['is_active'], FILTER_VALIDATE_BOOL),
            courses: $courses,
            createdAt: (string) $row['created_at'],
            updatedAt: (string) $row['updated_at'],
        );
    }
}

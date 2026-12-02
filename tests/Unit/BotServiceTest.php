<?php

declare(strict_types=1);

namespace TutorBot\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use TutorBot\Application\Bot\BotService;
use TutorBot\Domain\Model\Bot;
use TutorBot\Domain\Repository\BotRepositoryInterface;

final class BotServiceTest extends TestCase
{
    public function testCreateGeneratesSlugClampsParametersAndParsesCourses(): void
    {
        $repo = new InMemoryBotRepository();
        $service = new BotService($repo);

        $bot = $service->createFromInput([
            'name' => 'Tutor de Estadística I',
            'tutor_mode' => 'socratic',
            'similarity_threshold' => '1.8',
            'top_k' => '50',
            'temperature' => '-0.5',
            'primary_color' => 'invalid-color',
            'is_active' => '1',
            'moodle_courses_text' => "101 | Estadística I\n202 | Probabilidad\n101 | Duplicado",
        ]);

        self::assertSame('tutor-de-estadistica-i', $bot->slug);
        self::assertSame('socratic', $bot->tutorMode);
        self::assertSame(1.0, $bot->similarityThreshold);
        self::assertSame(20, $bot->topK);
        self::assertSame(0.0, $bot->temperature);
        self::assertSame('#1d4ed8', $bot->primaryColor);
        self::assertTrue($bot->isActive);
        self::assertCount(2, $bot->courses);
        self::assertSame('101', $bot->courses[0]['moodle_course_id']);
    }

    public function testCreateRejectsDuplicateSlug(): void
    {
        $repo = new InMemoryBotRepository();
        $service = new BotService($repo);

        $service->createFromInput(['name' => 'Historia', 'slug' => 'historia']);

        $this->expectException(InvalidArgumentException::class);
        $service->createFromInput(['name' => 'Historia II', 'slug' => 'historia']);
    }
}

final class InMemoryBotRepository implements BotRepositoryInterface
{
    /** @var array<int, Bot> */
    private array $items = [];
    private int $nextId = 1;

    public function findAll(): array
    {
        return array_values($this->items);
    }

    public function findById(int $id): ?Bot
    {
        return $this->items[$id] ?? null;
    }

    public function findBySlug(string $slug): ?Bot
    {
        foreach ($this->items as $bot) {
            if ($bot->slug === $slug) {
                return $bot;
            }
        }

        return null;
    }

    public function create(Bot $bot): Bot
    {
        $id = $this->nextId++;
        $saved = new Bot(
            id: $id,
            slug: $bot->slug,
            name: $bot->name,
            description: $bot->description,
            avatarUrl: $bot->avatarUrl,
            welcomeMessage: $bot->welcomeMessage,
            noAnswerMessage: $bot->noAnswerMessage,
            language: $bot->language,
            tone: $bot->tone,
            pedagogicalInstructions: $bot->pedagogicalInstructions,
            tutorMode: $bot->tutorMode,
            similarityThreshold: $bot->similarityThreshold,
            topK: $bot->topK,
            temperature: $bot->temperature,
            dailyMessageLimit: $bot->dailyMessageLimit,
            primaryColor: $bot->primaryColor,
            widgetPosition: $bot->widgetPosition,
            isActive: $bot->isActive,
            courses: $bot->courses,
        );
        $this->items[$id] = $saved;

        return $saved;
    }

    public function update(Bot $bot): Bot
    {
        $this->items[(int) $bot->id] = $bot;

        return $bot;
    }

    public function delete(int $id): void
    {
        unset($this->items[$id]);
    }
}

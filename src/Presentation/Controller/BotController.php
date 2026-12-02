<?php

declare(strict_types=1);

namespace TutorBot\Presentation\Controller;

use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TutorBot\Application\Auth\AuthService;
use TutorBot\Application\Bot\BotService;
use TutorBot\Domain\Model\Bot;
use TutorBot\Presentation\View\ViewRenderer;

/**
 * Controlador CRUD de chatbots-tutor y vista de prueba en el panel.
 */
final class BotController
{
    public function __construct(
        private readonly BotService $bots,
        private readonly AuthService $auth,
        private readonly ViewRenderer $view,
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        $query = $request->getQueryParams();

        return $this->view->render($response, 'bots/index', [
            'title' => 'Chatbots — TutorBot',
            'adminName' => $this->auth->currentAdminName(),
            'bots' => $this->bots->listAll(),
            'flashSuccess' => $query['ok'] ?? null,
            'flashError' => $query['err'] ?? null,
        ]);
    }

    public function createForm(Request $request, Response $response): Response
    {
        return $this->view->render($response, 'bots/form', [
            'title' => 'Nuevo Chatbot — TutorBot',
            'adminName' => $this->auth->currentAdminName(),
            'bot' => $this->defaultBot(),
            'isEdit' => false,
            'error' => null,
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $body = (array) ($request->getParsedBody() ?? []);
        try {
            $bot = $this->bots->createFromInput($body);

            return $response->withStatus(302)->withHeader(
                'Location',
                '/admin/bots/' . $bot->id . '/edit?ok=' . rawurlencode('Chatbot creado correctamente.')
            );
        } catch (InvalidArgumentException $e) {
            return $this->view->render($response->withStatus(422), 'bots/form', [
                'title' => 'Nuevo Chatbot — TutorBot',
                'adminName' => $this->auth->currentAdminName(),
                'bot' => $this->botFromInput($body, null),
                'isEdit' => false,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function editForm(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $bot = $this->bots->getById($id);
        if ($bot === null) {
            return $response->withStatus(302)->withHeader(
                'Location',
                '/admin/bots?err=' . rawurlencode('Chatbot no encontrado.')
            );
        }

        $query = $request->getQueryParams();

        return $this->view->render($response, 'bots/form', [
            'title' => 'Editar Chatbot — ' . $bot->name,
            'adminName' => $this->auth->currentAdminName(),
            'bot' => $bot,
            'isEdit' => true,
            'error' => null,
            'flashSuccess' => $query['ok'] ?? null,
        ]);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $body = (array) ($request->getParsedBody() ?? []);
        try {
            $this->bots->updateFromInput($id, $body);

            return $response->withStatus(302)->withHeader(
                'Location',
                '/admin/bots/' . $id . '/edit?ok=' . rawurlencode('Cambios guardados correctamente.')
            );
        } catch (InvalidArgumentException $e) {
            return $this->view->render($response->withStatus(422), 'bots/form', [
                'title' => 'Editar Chatbot — TutorBot',
                'adminName' => $this->auth->currentAdminName(),
                'bot' => $this->botFromInput($body, $id),
                'isEdit' => true,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $this->bots->delete($id);

        return $response->withStatus(302)->withHeader(
            'Location',
            '/admin/bots?ok=' . rawurlencode('Chatbot eliminado.')
        );
    }

    public function testView(Request $request, Response $response, array $args): Response
    {
        $id = (int) ($args['id'] ?? 0);
        $bot = $this->bots->getById($id);
        if ($bot === null) {
            return $response->withStatus(302)->withHeader(
                'Location',
                '/admin/bots?err=' . rawurlencode('Chatbot no encontrado.')
            );
        }

        return $this->view->render($response, 'bots/test', [
            'title' => 'Probar Chatbot — ' . $bot->name,
            'adminName' => $this->auth->currentAdminName(),
            'bot' => $bot,
        ]);
    }

    private function defaultBot(): Bot
    {
        return new Bot(
            id: null,
            slug: '',
            name: '',
            description: '',
            avatarUrl: '',
            welcomeMessage: '¡Hola! Soy tu tutor virtual. Pregúntame sobre los materiales del curso.',
            noAnswerMessage: 'No encuentro esa información en los materiales del curso disponibles en mi base de conocimientos.',
            language: 'es',
            tone: 'cercano, claro y académico',
            pedagogicalInstructions: '',
            tutorMode: 'direct',
            similarityThreshold: 0.65,
            topK: 5,
            temperature: 0.2,
            dailyMessageLimit: 50,
            primaryColor: '#1d4ed8',
            widgetPosition: 'bottom-right',
            isActive: true,
            courses: [],
        );
    }

    /**
     * @param array<string, mixed> $body
     */
    private function botFromInput(array $body, ?int $id): Bot
    {
        return new Bot(
            id: $id,
            slug: (string) ($body['slug'] ?? ''),
            name: (string) ($body['name'] ?? ''),
            description: (string) ($body['description'] ?? ''),
            avatarUrl: (string) ($body['avatar_url'] ?? ''),
            welcomeMessage: (string) ($body['welcome_message'] ?? ''),
            noAnswerMessage: (string) ($body['no_answer_message'] ?? ''),
            language: (string) ($body['language'] ?? 'es'),
            tone: (string) ($body['tone'] ?? ''),
            pedagogicalInstructions: (string) ($body['pedagogical_instructions'] ?? ''),
            tutorMode: (string) ($body['tutor_mode'] ?? 'direct'),
            similarityThreshold: (float) ($body['similarity_threshold'] ?? 0.65),
            topK: (int) ($body['top_k'] ?? 5),
            temperature: (float) ($body['temperature'] ?? 0.2),
            dailyMessageLimit: (int) ($body['daily_message_limit'] ?? 50),
            primaryColor: (string) ($body['primary_color'] ?? '#1d4ed8'),
            widgetPosition: (string) ($body['widget_position'] ?? 'bottom-right'),
            isActive: isset($body['is_active']),
            courses: [],
        );
    }
}

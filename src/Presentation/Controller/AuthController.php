<?php

declare(strict_types=1);

namespace TutorBot\Presentation\Controller;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TutorBot\Application\Auth\AuthService;
use TutorBot\Presentation\View\ViewRenderer;

/**
 * Controlador de inicio y cierre de sesión del panel de administración.
 */
final class AuthController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly ViewRenderer $view,
    ) {
    }

    public function showLogin(Request $request, Response $response): Response
    {
        if ($this->auth->currentAdminId() !== null) {
            return $response->withStatus(302)->withHeader('Location', '/admin/bots');
        }

        return $this->view->render($response, 'auth/login', [
            'title' => 'Iniciar sesión — TutorBot',
            'error' => null,
            'email' => '',
        ], null);
    }

    public function login(Request $request, Response $response): Response
    {
        $body = (array) ($request->getParsedBody() ?? []);
        $email = (string) ($body['email'] ?? '');
        $password = (string) ($body['password'] ?? '');

        try {
            $result = $this->auth->attemptLogin($email, $password);
        } catch (\Throwable $e) {
            return $this->view->render($response->withStatus(503), 'auth/login', [
                'title' => 'Iniciar sesión — TutorBot',
                'error' => 'No se pudo conectar a la base de datos. Verifica tu conexión o .env.',
                'email' => $email,
            ], null);
        }

        if (!$result['ok']) {
            return $this->view->render($response->withStatus(401), 'auth/login', [
                'title' => 'Iniciar sesión — TutorBot',
                'error' => $result['error'] ?? 'No se pudo iniciar sesión.',
                'email' => $email,
            ], null);
        }

        return $response->withStatus(302)->withHeader('Location', '/admin/bots');
    }

    public function logout(Request $request, Response $response): Response
    {
        $this->auth->logout();

        return $response->withStatus(302)->withHeader('Location', '/admin/login');
    }
}

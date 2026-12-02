<?php

declare(strict_types=1);

namespace TutorBot\Presentation\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response as SlimResponse;
use TutorBot\Application\Auth\AuthService;

/**
 * Protege las rutas del panel de administración exigiendo sesión activa.
 */
final class AdminAuthMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function process(Request $request, Handler $handler): Response
    {
        if ($this->auth->currentAdminId() === null) {
            $response = new SlimResponse(302);

            return $response->withHeader('Location', '/admin/login');
        }

        return $handler->handle($request);
    }
}

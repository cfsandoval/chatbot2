<?php

declare(strict_types=1);

namespace TutorBot\Presentation\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response as SlimResponse;
use TutorBot\Infrastructure\Security\CsrfService;

/**
 * Valida el token CSRF en peticiones mutadoras del panel de administración.
 */
final class CsrfMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly CsrfService $csrf)
    {
    }

    public function process(Request $request, Handler $handler): Response
    {
        $method = strtoupper($request->getMethod());
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $body = (array) ($request->getParsedBody() ?? []);
            $token = $body['_csrf_token'] ?? $request->getHeaderLine('X-CSRF-Token');

            if (!$this->csrf->validateToken(is_string($token) ? $token : null)) {
                $response = new SlimResponse(403);
                $response->getBody()->write('Solicitud rechazada: token CSRF inválido o expirado.');

                return $response->withHeader('Content-Type', 'text/plain; charset=utf-8');
            }
        }

        return $handler->handle($request);
    }
}

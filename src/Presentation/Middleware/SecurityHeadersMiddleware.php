<?php

declare(strict_types=1);

namespace TutorBot\Presentation\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;

/**
 * Añade cabeceras HTTP de seguridad a todas las respuestas del panel.
 */
final class SecurityHeadersMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Handler $handler): Response
    {
        $response = $handler->handle($request);
        $path = $request->getUri()->getPath();

        $response = $response
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        if (str_starts_with($path, '/admin')) {
            $response = $response
                ->withHeader('X-Frame-Options', 'DENY')
                ->withHeader(
                    'Content-Security-Policy',
                    "default-src 'self'; img-src 'self' https: data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; frame-ancestors 'none';"
                );
        }

        return $response;
    }
}

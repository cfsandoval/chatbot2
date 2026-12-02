<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;
use TutorBot\Infrastructure\Config\EnvLoader;

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';

EnvLoader::load($rootPath);

$app = AppFactory::create();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(
    EnvLoader::getBool('APP_DEBUG', false),
    true,
    true
);

$app->get('/health', function (Request $request, Response $response): Response {
    $payload = json_encode([
        'status' => 'ok',
        'app' => 'TutorBot',
        'env' => EnvLoader::get('APP_ENV', 'production'),
    ], JSON_UNESCAPED_UNICODE);

    $response->getBody()->write($payload !== false ? $payload : '{"status":"ok"}');

    return $response->withHeader('Content-Type', 'application/json; charset=utf-8');
});

$app->get('/', function (Request $request, Response $response): Response {
    $response->getBody()->write('<h1>TutorBot</h1><p>Servicio operativo. Panel disponible en la Fase 2.</p>');

    return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
});

$app->run();

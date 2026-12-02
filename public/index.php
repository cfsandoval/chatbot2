<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;
use Slim\Routing\RouteCollectorProxy;
use TutorBot\Infrastructure\Config\EnvLoader;
use TutorBot\Presentation\Controller\AuthController;
use TutorBot\Presentation\Controller\BotController;
use TutorBot\Presentation\Middleware\AdminAuthMiddleware;
use TutorBot\Presentation\Middleware\CsrfMiddleware;
use TutorBot\Presentation\Middleware\SecurityHeadersMiddleware;

$rootPath = dirname(__DIR__);
require_once $rootPath . '/vendor/autoload.php';

EnvLoader::load($rootPath);

$containerFactory = require $rootPath . '/config/container.php';
$container = $containerFactory($rootPath);

AppFactory::setContainer($container);
$app = AppFactory::create();

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->add(SecurityHeadersMiddleware::class);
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
    return $response->withStatus(302)->withHeader('Location', '/admin/bots');
});

// Rutas públicas de autenticación del panel
$app->get('/admin/login', [AuthController::class, 'showLogin']);
$app->post('/admin/login', [AuthController::class, 'login'])->add(CsrfMiddleware::class);

// Rutas protegidas del panel de administración
$app->group('/admin', function (RouteCollectorProxy $group): void {
    $group->get('', function (Request $request, Response $response): Response {
        return $response->withStatus(302)->withHeader('Location', '/admin/bots');
    });
    $group->post('/logout', [AuthController::class, 'logout']);

    $group->get('/bots', [BotController::class, 'index']);
    $group->get('/bots/new', [BotController::class, 'createForm']);
    $group->post('/bots', [BotController::class, 'store']);
    $group->get('/bots/{id:[0-9]+}/edit', [BotController::class, 'editForm']);
    $group->post('/bots/{id:[0-9]+}', [BotController::class, 'update']);
    $group->post('/bots/{id:[0-9]+}/delete', [BotController::class, 'delete']);
    $group->get('/bots/{id:[0-9]+}/test', [BotController::class, 'testView']);
})
    ->add(CsrfMiddleware::class)
    ->add(AdminAuthMiddleware::class);

$app->run();

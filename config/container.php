<?php

declare(strict_types=1);

use DI\ContainerBuilder;
use Psr\Container\ContainerInterface;
use TutorBot\Application\Auth\AuthService;
use TutorBot\Application\Bot\BotService;
use TutorBot\Domain\Repository\AdminRepositoryInterface;
use TutorBot\Domain\Repository\BotRepositoryInterface;
use TutorBot\Infrastructure\Database\ConnectionProvider;
use TutorBot\Infrastructure\Database\PgSql\PgSqlAdminRepository;
use TutorBot\Infrastructure\Database\PgSql\PgSqlBotRepository;
use TutorBot\Infrastructure\Security\CsrfService;
use TutorBot\Presentation\Controller\AuthController;
use TutorBot\Presentation\Controller\BotController;
use TutorBot\Presentation\Middleware\AdminAuthMiddleware;
use TutorBot\Presentation\Middleware\CsrfMiddleware;
use TutorBot\Presentation\Middleware\SecurityHeadersMiddleware;
use TutorBot\Presentation\View\ViewRenderer;

return static function (string $rootPath): ContainerInterface {
    $builder = new ContainerBuilder();

    $builder->addDefinitions([
        ConnectionProvider::class => static fn (): ConnectionProvider => new ConnectionProvider(),
        CsrfService::class => static fn (): CsrfService => new CsrfService(),

        AdminRepositoryInterface::class => static fn (ContainerInterface $c): AdminRepositoryInterface => new PgSqlAdminRepository($c->get(ConnectionProvider::class)),
        BotRepositoryInterface::class => static fn (ContainerInterface $c): BotRepositoryInterface => new PgSqlBotRepository($c->get(ConnectionProvider::class)),

        AuthService::class => static fn (ContainerInterface $c): AuthService => new AuthService(
            $c->get(AdminRepositoryInterface::class),
            $c->get(CsrfService::class)
        ),
        BotService::class => static fn (ContainerInterface $c): BotService => new BotService(
            $c->get(BotRepositoryInterface::class)
        ),

        ViewRenderer::class => static fn (ContainerInterface $c): ViewRenderer => new ViewRenderer(
            $rootPath . '/src/Presentation/View',
            $c->get(CsrfService::class)
        ),

        AuthController::class => static fn (ContainerInterface $c): AuthController => new AuthController(
            $c->get(AuthService::class),
            $c->get(ViewRenderer::class)
        ),
        BotController::class => static fn (ContainerInterface $c): BotController => new BotController(
            $c->get(BotService::class),
            $c->get(AuthService::class),
            $c->get(ViewRenderer::class)
        ),

        AdminAuthMiddleware::class => static fn (ContainerInterface $c): AdminAuthMiddleware => new AdminAuthMiddleware(
            $c->get(AuthService::class)
        ),
        CsrfMiddleware::class => static fn (ContainerInterface $c): CsrfMiddleware => new CsrfMiddleware(
            $c->get(CsrfService::class)
        ),
        SecurityHeadersMiddleware::class => static fn (): SecurityHeadersMiddleware => new SecurityHeadersMiddleware(),
    ]);

    return $builder->build();
};

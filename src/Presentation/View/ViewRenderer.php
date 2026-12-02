<?php

declare(strict_types=1);

namespace TutorBot\Presentation\View;

use Psr\Http\Message\ResponseInterface as Response;
use TutorBot\Infrastructure\Security\CsrfService;

/**
 * Renderizador simple de plantillas PHP con escape XSS seguro y layout compartido.
 */
final class ViewRenderer
{
    public function __construct(
        private readonly string $viewsPath,
        private readonly CsrfService $csrf,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(Response $response, string $template, array $data = [], ?string $layout = 'layout'): Response
    {
        $e = static fn (mixed $value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $csrfToken = $this->csrf->getToken();

        $templateFile = $this->viewsPath . '/' . ltrim($template, '/') . '.php';
        $content = $this->capture($templateFile, array_merge($data, [
            'e' => $e,
            'csrfToken' => $csrfToken,
        ]));

        if ($layout !== null) {
            $layoutFile = $this->viewsPath . '/' . ltrim($layout, '/') . '.php';
            $html = $this->capture($layoutFile, array_merge($data, [
                'e' => $e,
                'csrfToken' => $csrfToken,
                'content' => $content,
            ]));
        } else {
            $html = $content;
        }

        $response->getBody()->write($html);

        return $response->withHeader('Content-Type', 'text/html; charset=utf-8');
    }

    /**
     * @param array<string, mixed> $vars
     */
    private function capture(string $filePath, array $vars): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        require $filePath;

        return (string) ob_get_clean();
    }
}

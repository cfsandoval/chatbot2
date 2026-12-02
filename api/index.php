<?php

declare(strict_types=1);

/**
 * Punto de entrada para Vercel Serverless Functions (vercel-php).
 * Delega todas las peticiones al front controller estándar en public/index.php.
 */

require __DIR__ . '/../public/index.php';

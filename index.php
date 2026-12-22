<?php

declare(strict_types=1);

/**
 * GestorPro — Página inicial (Landing Page) e roteador principal.
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
$app = new Application();
$app->run();

<?php

declare(strict_types=1);

/**
 * GestorPro — PWA: manifesto instalável da plataforma e das lojas
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/manifest.webmanifest');
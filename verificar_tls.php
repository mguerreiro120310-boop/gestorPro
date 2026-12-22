<?php

declare(strict_types=1);

/**
 * GestorPro — Infraestrutura: validação On-Demand TLS para Caddy
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/internal/tls-check');
<?php

declare(strict_types=1);

/**
 * GestorPro — Autenticação: criação de conta, empresa e loja virtual
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/cadastro');
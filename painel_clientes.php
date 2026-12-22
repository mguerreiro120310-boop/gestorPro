<?php

declare(strict_types=1);

/**
 * GestorPro — Painel do Lojista: base de clientes e histórico de compras
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/painel/clientes');
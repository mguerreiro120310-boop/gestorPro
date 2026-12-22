<?php

declare(strict_types=1);

/**
 * GestorPro — Painel do Lojista: planos, limites e histórico de assinatura
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/painel/assinatura');
<?php

declare(strict_types=1);

/**
 * GestorPro — Admin da Plataforma: edição global de preços e limites dos planos
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/painel/plataforma/planos');
<?php

declare(strict_types=1);

/**
 * GestorPro — Loja Pública: finalização de compra como visitante
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/loja/aura-casa/checkout');
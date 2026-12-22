<?php

declare(strict_types=1);

/**
 * GestorPro — Loja Pública: catálogo completo com busca e filtros
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/loja/aura-casa/catalogo');
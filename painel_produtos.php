<?php

declare(strict_types=1);

/**
 * GestorPro — Painel do Lojista: cadastro, fotos e gestão de produtos
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/painel/produtos');
<?php

declare(strict_types=1);

/**
 * GestorPro — Painel do Lojista: personalização de cores, logo e banner
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/painel/aparencia');
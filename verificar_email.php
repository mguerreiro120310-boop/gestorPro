<?php

declare(strict_types=1);

/**
 * GestorPro — Autenticação: confirmação de e-mail por token
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/verificar-email');
<?php

declare(strict_types=1);

/**
 * GestorPro — Autenticação: solicitação e redefinição de senha
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/esqueci-senha');
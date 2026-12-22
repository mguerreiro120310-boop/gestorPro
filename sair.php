<?php

declare(strict_types=1);

/**
 * GestorPro — Autenticação: encerramento seguro da sessão
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/logout');
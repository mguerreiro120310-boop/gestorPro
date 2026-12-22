<?php

declare(strict_types=1);

/**
 * GestorPro — Institucional: termos de uso e política de privacidade (LGPD)
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/termos');
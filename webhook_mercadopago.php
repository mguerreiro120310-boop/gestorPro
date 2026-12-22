<?php

declare(strict_types=1);

/**
 * GestorPro — Integração: recebimento autenticado de webhooks do Mercado Pago
 */

require_once __DIR__ . '/includes/Application.php';

use App\Core\Application;

Application::bootstrap();
(new Application())->run('/webhooks/mercadopago');
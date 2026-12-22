<?php

declare(strict_types=1);

namespace App\Controllers\Webhook;

use App\Core\Request;
use App\Core\Response;
use App\Services\PaymentGateway\PaymentService;

final class PaymentWebhookController
{
    public function mercadoPago(Request $request): Response
    {
        $headers = [
            'x-signature' => $request->header('X-Signature') ?? '',
            'x-request-id' => $request->header('X-Request-Id') ?? '',
        ];
        $query = $request->query();
        $body = $request->json();

        $service = new PaymentService();
        $result = $service->handleMercadoPagoWebhook($headers, is_array($query) ? $query : [], $body);

        return Response::json([
            'ok' => $result['ok'],
            'message' => $result['message'],
        ], (int) $result['code']);
    }
}

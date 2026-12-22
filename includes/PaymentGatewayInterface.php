<?php

declare(strict_types=1);

namespace App\Services\PaymentGateway;

interface PaymentGatewayInterface
{
    /**
     * Inicia um pagamento real no provedor.
     * Deve retornar: ['external_id' => ?string, 'status' => string, 'payment_url' => ?string, 'qr_code' => ?string, 'qr_code_base64' => ?string, 'payload' => array]
     */
    public function createOrderPayment(array $order, array $store, string $idempotencyKey): array;

    /**
     * Valida assinatura HMAC-SHA256 do webhook do provedor.
     */
    public function verifyWebhookSignature(array $headers, array $queryParams, string $webhookSecret): bool;

    /**
     * Consulta o status oficial de um pagamento diretamente na API do provedor.
     */
    public function fetchPaymentStatus(string $externalPaymentId, string $accessToken): array;
}

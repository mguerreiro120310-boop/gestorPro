<?php

declare(strict_types=1);

namespace App\Services\PaymentGateway;

use App\Core\Logger;
use RuntimeException;

/**
 * Integração real com a API REST v1 do Mercado Pago (Pix, Boleto e Checkout Pro / Cartão).
 * Nunca armazena dados de cartão nem simula aprovação de pagamento.
 */
final class MercadoPagoGateway implements PaymentGatewayInterface
{
    private const API_BASE = 'https://api.mercadopago.com';

    public function createOrderPayment(array $order, array $store, string $idempotencyKey): array
    {
        $accessToken = decrypt_secret($store['mp_access_token_enc'] ?? null);
        if ($accessToken === '') {
            $cfg = require dirname(__DIR__) . '/config/payments.php';
            $accessToken = (string) ($cfg['mercadopago']['access_token'] ?? '');
        }

        // Sem credenciais do Mercado Pago: se o lojista cadastrou Chave Pix direta, gera Pix Copia e Cola (BR Code) real;
        // mantém sempre o pedido honestamente em 'pending' (aguardando pagamento), sem simular aprovação!
        if ($accessToken === '') {
            $method = (string) ($order['payment_method'] ?? 'pix');
            $pixKey = trim((string) ($store['pix_key'] ?? ''));
            if ($method === 'pix' && $pixKey !== '') {
                $brCode = \App\Services\PixPayloadService::generate(
                    $pixKey,
                    (string) ($store['pix_beneficiary_name'] ?: $store['name']),
                    (string) ($store['pix_city'] ?: 'SAO PAULO'),
                    (float) $order['total'],
                    (string) $order['order_number']
                );
                return [
                    'external_id' => null,
                    'status' => 'pending',
                    'payment_url' => null,
                    'qr_code' => $brCode,
                    'qr_code_base64' => null,
                    'payload' => [
                        'mode' => 'direct_store_pix',
                        'pix_key' => $pixKey,
                        'beneficiary' => (string) ($store['pix_beneficiary_name'] ?: $store['name']),
                    ],
                ];
            }

            return [
                'external_id' => null,
                'status' => 'pending',
                'payment_url' => null,
                'qr_code' => null,
                'qr_code_base64' => null,
                'payload' => [
                    'mode' => 'awaiting_merchant_gateway_config',
                    'message' => 'Gateway Mercado Pago ou Chave Pix ainda não configurados pelo lojista. Pedido registrado aguardando pagamento.',
                ],
            ];
        }

        $method = (string) ($order['payment_method'] ?? 'pix');
        $webhookUrl = rtrim((string) config('url'), '/') . '/webhooks/mercadopago?store_id=' . (int) $store['id'];
        $orderReturnPath = store_url($store, 'pedido/' . $order['order_number']);
        if (!empty($order['public_token'])) {
            $orderReturnPath .= '?token=' . urlencode((string) $order['public_token']);
        }
        $returnUrl = str_starts_with($orderReturnPath, 'http')
            ? $orderReturnPath
            : rtrim((string) config('url'), '/') . $orderReturnPath;

        if ($method === 'pix') {
            $body = [
                'transaction_amount' => round((float) $order['total'], 2),
                'description' => sprintf('Pedido %s - %s', $order['order_number'], $store['name']),
                'payment_method_id' => 'pix',
                'external_reference' => (string) $order['order_number'],
                'notification_url' => $webhookUrl,
                'payer' => [
                    'email' => (string) $order['customer_email'],
                    'first_name' => (string) $order['customer_name'],
                ],
            ];
            $res = $this->request('POST', '/v1/payments', $accessToken, $body, $idempotencyKey);
            $txData = $res['point_of_interaction']['transaction_data'] ?? [];
            return [
                'external_id' => isset($res['id']) ? (string) $res['id'] : null,
                'status' => $this->mapStatus((string) ($res['status'] ?? 'pending')),
                'payment_url' => $txData['ticket_url'] ?? null,
                'qr_code' => $txData['qr_code'] ?? null,
                'qr_code_base64' => $txData['qr_code_base64'] ?? null,
                'payload' => $res,
            ];
        }

        // Cartão de crédito ou Boleto via Checkout Pro (sem nunca trafegar número de cartão pelo nosso servidor)
        $items = [];
        foreach ($order['items'] ?? [] as $item) {
            $items[] = [
                'title' => (string) $item['product_name'],
                'quantity' => (int) $item['quantity'],
                'currency_id' => 'BRL',
                'unit_price' => round((float) $item['unit_price'], 2),
            ];
        }
        if ((float) ($order['shipping_total'] ?? 0) > 0) {
            $items[] = [
                'title' => 'Frete (' . ($order['shipping_method_name'] ?? 'Entrega') . ')',
                'quantity' => 1,
                'currency_id' => 'BRL',
                'unit_price' => round((float) $order['shipping_total'], 2),
            ];
        }

        $prefBody = [
            'items' => $items,
            'external_reference' => (string) $order['order_number'],
            'notification_url' => $webhookUrl,
            'payer' => [
                'name' => (string) $order['customer_name'],
                'email' => (string) $order['customer_email'],
            ],
            'back_urls' => [
                'success' => $returnUrl,
                'pending' => $returnUrl,
                'failure' => $returnUrl,
            ],
            'auto_return' => 'approved',
        ];

        $res = $this->request('POST', '/checkout/preferences', $accessToken, $prefBody, $idempotencyKey);
        return [
            'external_id' => isset($res['id']) ? 'pref:' . (string) $res['id'] : null,
            'status' => 'pending',
            'payment_url' => $res['init_point'] ?? ($res['sandbox_init_point'] ?? null),
            'qr_code' => null,
            'qr_code_base64' => null,
            'payload' => $res,
        ];
    }

    /**
     * Cria preferência real de pagamento de assinatura SaaS usando as credenciais da plataforma.
     */
    public function createSubscriptionPayment(array $subscription, array $plan, string $payerEmail, string $idempotencyKey): array
    {
        $cfg = require dirname(__DIR__) . '/config/payments.php';
        $accessToken = (string) ($cfg['mercadopago']['access_token'] ?? '');

        if ($accessToken === '') {
            return [
                'external_id' => null,
                'status' => 'pending',
                'payment_url' => null,
                'qr_code' => null,
                'qr_code_base64' => null,
                'payload' => [
                    'mode' => 'awaiting_platform_gateway_config',
                    'message' => 'Aguardando confirmação do pagamento da assinatura pela plataforma.',
                ],
            ];
        }

        $subId = (int) $subscription['id'];
        $webhookUrl = rtrim((string) config('url'), '/') . '/webhooks/mercadopago?subscription_id=' . $subId;
        $returnUrl = rtrim((string) config('url'), '/') . '/painel/assinatura';

        $prefBody = [
            'items' => [[
                'title' => sprintf('GestorPro — Plano %s (%s)', $plan['name'], $subscription['billing_cycle'] === 'yearly' ? 'Anual' : 'Mensal'),
                'quantity' => 1,
                'currency_id' => 'BRL',
                'unit_price' => round((float) $subscription['amount'], 2),
            ]],
            'external_reference' => 'SUB-' . $subId,
            'notification_url' => $webhookUrl,
            'payer' => ['email' => $payerEmail],
            'back_urls' => [
                'success' => $returnUrl,
                'pending' => $returnUrl,
                'failure' => $returnUrl,
            ],
            'auto_return' => 'approved',
        ];

        $res = $this->request('POST', '/checkout/preferences', $accessToken, $prefBody, $idempotencyKey);
        return [
            'external_id' => isset($res['id']) ? 'pref:' . (string) $res['id'] : null,
            'status' => 'pending',
            'payment_url' => $res['init_point'] ?? ($res['sandbox_init_point'] ?? null),
            'qr_code' => null,
            'qr_code_base64' => null,
            'payload' => $res,
        ];
    }

    /**
     * Valida cabeçalho `x-signature` do Mercado Pago conforme documentação oficial:
     * manifest: "id:{data.id};request-id:{x-request-id};ts:{ts};"
     */
    public function verifyWebhookSignature(array $headers, array $queryParams, string $webhookSecret): bool
    {
        if ($webhookSecret === '') {
            return false;
        }
        $xSignature = (string) ($headers['x-signature'] ?? '');
        $xRequestId = (string) ($headers['x-request-id'] ?? '');
        $dataId = (string) ($queryParams['data.id'] ?? $queryParams['data_id'] ?? $queryParams['id'] ?? '');

        if ($xSignature === '' || $dataId === '') {
            return false;
        }

        $ts = '';
        $v1 = '';
        foreach (explode(',', $xSignature) as $part) {
            $kv = explode('=', trim($part), 2);
            if (count($kv) === 2) {
                if ($kv[0] === 'ts') {
                    $ts = trim($kv[1]);
                } elseif ($kv[0] === 'v1') {
                    $v1 = trim($kv[1]);
                }
            }
        }

        if ($ts === '' || $v1 === '') {
            return false;
        }

        $manifest = sprintf('id:%s;request-id:%s;ts:%s;', strtolower($dataId), $xRequestId, $ts);
        $expected = hash_hmac('sha256', $manifest, $webhookSecret);

        return hash_equals($expected, $v1);
    }

    public function fetchPaymentStatus(string $externalPaymentId, string $accessToken): array
    {
        if ($accessToken === '') {
            throw new RuntimeException('Access Token do Mercado Pago não configurado.');
        }
        $res = $this->request('GET', '/v1/payments/' . rawurlencode($externalPaymentId), $accessToken);
        return [
            'external_id' => (string) ($res['id'] ?? $externalPaymentId),
            'status' => $this->mapStatus((string) ($res['status'] ?? 'pending')),
            'external_reference' => (string) ($res['external_reference'] ?? ''),
            'payload' => $res,
        ];
    }

    public function mapStatus(string $mpStatus): string
    {
        return match (strtolower($mpStatus)) {
            'approved' => 'approved',
            'rejected' => 'rejected',
            'cancelled' => 'cancelled',
            'refunded', 'charged_back' => 'refunded',
            default => 'pending',
        };
    }

    private function request(string $method, string $endpoint, string $accessToken, ?array $body = null, ?string $idempotencyKey = null): array
    {
        $ch = curl_init(self::API_BASE . $endpoint);
        if ($ch === false) {
            throw new RuntimeException('Falha ao inicializar cliente HTTP cURL.');
        }

        $headers = [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json',
            'Accept: application/json',
        ];
        if ($idempotencyKey !== null) {
            $headers[] = 'X-Idempotency-Key: ' . $idempotencyKey;
        }

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }

        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            Logger::error('Mercado Pago cURL error', ['error' => $curlErr, 'endpoint' => $endpoint]);
            throw new RuntimeException('Falha de comunicação com o provedor de pagamentos.');
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded) || $httpCode >= 400) {
            Logger::error('Mercado Pago API error', ['http_code' => $httpCode, 'response' => $raw]);
            throw new RuntimeException('O provedor de pagamentos retornou um erro ao processar a transação (HTTP ' . $httpCode . ').');
        }

        return $decoded;
    }
}

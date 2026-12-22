<?php

declare(strict_types=1);

namespace App\Services\PaymentGateway;

use App\Core\Database;
use App\Core\Logger;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\PlanRepository;
use App\Repositories\StoreRepository;
use App\Services\AuditService;

final class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayInterface $gateway = new MercadoPagoGateway(),
        private readonly PaymentRepository $payments = new PaymentRepository(),
        private readonly OrderRepository $orders = new OrderRepository(),
        private readonly StoreRepository $stores = new StoreRepository(),
        private readonly PlanRepository $plans = new PlanRepository(),
        private readonly AuditService $audit = new AuditService()
    ) {
    }

    public function initiateOrderPayment(array $order, array $store): array
    {
        $idempotencyKey = sprintf('order-%d-%d-%s', $store['id'], $order['id'], $order['order_number']);
        $existing = $this->payments->findByIdempotencyKey($idempotencyKey);
        if ($existing !== null) {
            return $existing;
        }

        try {
            $result = $this->gateway->createOrderPayment($order, $store, $idempotencyKey);
        } catch (\Throwable $e) {
            Logger::error('Payment initiation fallback to pending', ['order' => $order['order_number'], 'error' => $e->getMessage()]);
            $result = [
                'external_id' => null,
                'status' => 'pending',
                'payment_url' => null,
                'qr_code' => null,
                'qr_code_base64' => null,
                'payload' => ['error' => $e->getMessage()],
            ];
        }

        $paymentId = $this->payments->create([
            'store_id' => (int) $store['id'],
            'order_id' => (int) $order['id'],
            'provider' => (string) ($store['payment_provider'] ?? 'mercadopago'),
            'method' => (string) $order['payment_method'],
            'external_id' => $result['external_id'],
            'idempotency_key' => $idempotencyKey,
            'amount' => (float) $order['total'],
            'currency' => 'BRL',
            'status' => $result['status'],
            'payment_url' => $result['payment_url'],
            'qr_code' => $result['qr_code'],
            'qr_code_base64' => $result['qr_code_base64'],
            'payload' => $result['payload'],
        ]);

        return ['id' => $paymentId] + $result;
    }

    public function initiateSubscriptionPayment(array $subscription, array $plan, string $payerEmail): array
    {
        $idempotencyKey = sprintf('sub-%d-%d-%s', $subscription['company_id'], $subscription['id'], $subscription['billing_cycle']);
        $existing = $this->payments->findByIdempotencyKey($idempotencyKey);
        if ($existing !== null) {
            return $existing;
        }

        try {
            if ($this->gateway instanceof MercadoPagoGateway) {
                $result = $this->gateway->createSubscriptionPayment($subscription, $plan, $payerEmail, $idempotencyKey);
            } else {
                $result = ['external_id' => null, 'status' => 'pending', 'payment_url' => null, 'qr_code' => null, 'qr_code_base64' => null, 'payload' => []];
            }
        } catch (\Throwable $e) {
            Logger::error('Subscription payment initiation failed', ['subscription_id' => $subscription['id'], 'error' => $e->getMessage()]);
            $result = [
                'external_id' => null,
                'status' => 'pending',
                'payment_url' => null,
                'qr_code' => null,
                'qr_code_base64' => null,
                'payload' => ['error' => $e->getMessage()],
            ];
        }

        $paymentId = $this->payments->create([
            'store_id' => null,
            'order_id' => null,
            'subscription_id' => (int) $subscription['id'],
            'provider' => 'mercadopago',
            'method' => 'checkout_pro',
            'external_id' => $result['external_id'],
            'idempotency_key' => $idempotencyKey,
            'amount' => (float) $subscription['amount'],
            'currency' => 'BRL',
            'status' => $result['status'],
            'payment_url' => $result['payment_url'],
            'qr_code' => null,
            'qr_code_base64' => null,
            'payload' => $result['payload'],
        ]);

        return ['id' => $paymentId] + $result;
    }

    /**
     * Processa notificação autenticada do Mercado Pago (Pix direto, Cartão/Boleto via Checkout Pro e Assinaturas SaaS).
     * Corrige a reconciliação entre preference_id e payment.id consultando external_reference na API oficial.
     */
    public function handleMercadoPagoWebhook(array $headers, array $queryParams, array $body): array
    {
        $externalId = trim((string) ($body['data']['id'] ?? $queryParams['data.id'] ?? $queryParams['id'] ?? ''));
        if ($externalId === '') {
            return ['ok' => false, 'code' => 400, 'message' => 'Identificador de pagamento ausente.'];
        }

        $cfg = require dirname(__DIR__) . '/config/payments.php';
        $platformSecret = (string) ($cfg['mercadopago']['webhook_secret'] ?? '');
        $platformToken = (string) ($cfg['mercadopago']['access_token'] ?? '');

        // 1. Tenta localizar pelo external_id direto (caso Pix ou re-notificação idempotente)
        $payment = $this->payments->findByExternalId('mercadopago', $externalId);

        $store = null;
        if ($payment !== null && !empty($payment['store_id'])) {
            $store = $this->stores->findByIdWithSettings((int) $payment['store_id']);
        } elseif (!empty($queryParams['store_id'])) {
            $store = $this->stores->findByIdWithSettings((int) $queryParams['store_id']);
        }

        $secret = $store ? decrypt_secret($store['mp_webhook_secret_enc'] ?? null) : '';
        $accessToken = $store ? decrypt_secret($store['mp_access_token_enc'] ?? null) : '';
        if ($secret === '') {
            $secret = $platformSecret;
        }
        if ($accessToken === '') {
            $accessToken = $platformToken;
        }

        // 2. Valida assinatura HMAC ANTES de confiar na notificação
        $queryForSig = $queryParams;
        if (!isset($queryForSig['data.id'])) {
            $queryForSig['data.id'] = $externalId;
        }
        if (!$this->gateway->verifyWebhookSignature($headers, $queryForSig, $secret)) {
            Logger::error('Webhook signature validation failed', ['external_id' => $externalId]);
            return ['ok' => false, 'code' => 401, 'message' => 'Assinatura do webhook inválida.'];
        }

        // 3. Consulta o status oficial e external_reference diretamente na API do Mercado Pago
        $remote = $this->gateway->fetchPaymentStatus($externalId, $accessToken);
        $newStatus = $remote['status'];
        $externalRef = trim((string) ($remote['external_reference'] ?? ''));

        // 4. Se não achou por external_id (ex.: Checkout Pro gravou pref:XYZ mas webhook enviou payment.id), reconcilia por external_reference!
        if ($payment === null && $externalRef !== '') {
            if (str_starts_with($externalRef, 'SUB-')) {
                $subId = (int) substr($externalRef, 4);
                if ($subId > 0) {
                    $payment = $this->payments->findLatestBySubscriptionId($subId);
                }
            } elseif ($store !== null) {
                $payment = $this->payments->findPendingByOrderNumber($externalRef, (int) $store['id']);
            }
        }

        if ($payment === null) {
            return ['ok' => false, 'code' => 404, 'message' => 'Transação não localizada para reconciliação.'];
        }

        // 5. Idempotência: se já está nesse status e com external_id gravado, retorna 200 sem duplicar eventos
        if ($payment['status'] === $newStatus && (string) ($payment['external_id'] ?? '') === $externalId) {
            return ['ok' => true, 'code' => 200, 'message' => 'Notificação já processada (idempotente).'];
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $this->payments->updateStatus((int) $payment['id'], $newStatus, $remote['payload'], $externalId);

            // Reconciliação de Pedido de Loja
            if (!empty($payment['order_id']) && !empty($payment['store_id'])) {
                $order = $this->orders->findForStore((int) $payment['order_id'], (int) $payment['store_id']);
                if ($order !== null) {
                    $nextOrderStatus = match ($newStatus) {
                        'approved' => $order['status'] === 'awaiting_payment' ? 'payment_approved' : $order['status'],
                        'cancelled', 'refunded' => 'cancelled',
                        default => $order['status'],
                    };

                    $pdo->prepare("UPDATE orders SET payment_status = :ps, status = :st WHERE id = :oid AND store_id = :sid")
                        ->execute([
                            'ps' => $newStatus,
                            'st' => $nextOrderStatus,
                            'oid' => (int) $order['id'],
                            'sid' => (int) $payment['store_id'],
                        ]);

                    if ($nextOrderStatus !== $order['status']) {
                        $pdo->prepare("
                            INSERT INTO order_status_history (store_id, order_id, from_status, to_status, comment)
                            VALUES (:s, :oid, :from, :to, :comment)
                        ")->execute([
                            's' => (int) $payment['store_id'],
                            'oid' => (int) $order['id'],
                            'from' => $order['status'],
                            'to' => $nextOrderStatus,
                            'comment' => 'Atualizado automaticamente via webhook Mercado Pago (#' . $externalId . ')',
                        ]);
                    }
                }
            }

            // Reconciliação de Assinatura SaaS
            if (!empty($payment['subscription_id']) && $newStatus === 'approved') {
                $this->plans->activateSubscriptionInTransaction((int) $payment['subscription_id'], $externalId);
            }

            $pdo->commit();
            $this->audit->record('payment.webhook_processed', 'payment', (int) $payment['id'], ['status' => $newStatus, 'external_id' => $externalId], null, !empty($payment['store_id']) ? (int) $payment['store_id'] : null);
            return ['ok' => true, 'code' => 200, 'message' => 'Status atualizado com sucesso.'];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Logger::error('Webhook DB update error', ['error' => $e->getMessage()]);
            return ['ok' => false, 'code' => 500, 'message' => 'Erro interno ao processar webhook.'];
        }
    }
}

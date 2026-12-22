<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class PaymentRepository
{
    public function create(array $data): int
    {
        $stmt = Database::connection()->prepare("
            INSERT INTO payments (
                store_id, order_id, subscription_id, provider, method, external_id,
                idempotency_key, amount, currency, status, payment_url, qr_code, qr_code_base64, payload_json
            ) VALUES (
                :store_id, :order_id, :subscription_id, :provider, :method, :external_id,
                :idempotency_key, :amount, :currency, :status, :payment_url, :qr_code, :qr_code_base64, :payload_json
            )
        ");
        $stmt->execute([
            'store_id' => $data['store_id'] ?? null,
            'order_id' => $data['order_id'] ?? null,
            'subscription_id' => $data['subscription_id'] ?? null,
            'provider' => $data['provider'] ?? 'mercadopago',
            'method' => $data['method'] ?? 'pix',
            'external_id' => $data['external_id'] ?? null,
            'idempotency_key' => $data['idempotency_key'],
            'amount' => (float) $data['amount'],
            'currency' => $data['currency'] ?? 'BRL',
            'status' => $data['status'] ?? 'pending',
            'payment_url' => $data['payment_url'] ?? null,
            'qr_code' => $data['qr_code'] ?? null,
            'qr_code_base64' => $data['qr_code_base64'] ?? null,
            'payload_json' => isset($data['payload']) ? json_encode($data['payload'], JSON_UNESCAPED_UNICODE) : null,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function findByExternalId(string $provider, string $externalId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT * FROM payments WHERE provider = :p AND external_id = :ext LIMIT 1
        ");
        $stmt->execute(['p' => $provider, 'ext' => $externalId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByIdempotencyKey(string $key): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM payments WHERE idempotency_key = :k LIMIT 1");
        $stmt->execute(['k' => $key]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findPendingByOrderNumber(string $orderNumber, int $storeId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT p.*
            FROM payments p
            INNER JOIN orders o ON o.id = p.order_id AND o.store_id = p.store_id
            WHERE o.order_number = :num AND o.store_id = :sid
            ORDER BY p.id DESC
            LIMIT 1
        ");
        $stmt->execute(['num' => $orderNumber, 'sid' => $storeId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findLatestBySubscriptionId(int $subscriptionId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT * FROM payments WHERE subscription_id = :sub ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute(['sub' => $subscriptionId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateStatus(int $paymentId, string $status, ?array $payload = null, ?string $externalId = null): void
    {
        $stmt = Database::connection()->prepare("
            UPDATE payments
            SET status = :status,
                external_id = COALESCE(:ext_id, external_id),
                paid_at = CASE WHEN :is_approved = 1 AND paid_at IS NULL THEN NOW() ELSE paid_at END,
                payload_json = COALESCE(:payload, payload_json)
            WHERE id = :id
        ");
        $stmt->execute([
            'status' => $status,
            'ext_id' => $externalId,
            'is_approved' => $status === 'approved' ? 1 : 0,
            'payload' => $payload !== null ? json_encode($payload, JSON_UNESCAPED_UNICODE) : null,
            'id' => $paymentId,
        ]);
    }
}

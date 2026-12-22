<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class CouponRepository
{
    public function listForStore(int $storeId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT * FROM coupons WHERE store_id = :s ORDER BY created_at DESC
        ");
        $stmt->execute(['s' => $storeId]);
        return $stmt->fetchAll();
    }

    public function findByCode(int $storeId, string $code): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT * FROM coupons WHERE store_id = :s AND code = :code LIMIT 1
        ");
        $stmt->execute(['s' => $storeId, 'code' => strtoupper(trim($code))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByIdForStore(int $id, int $storeId): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM coupons WHERE id = :id AND store_id = :s LIMIT 1");
        $stmt->execute(['id' => $id, 's' => $storeId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Busca e trava o registro do cupom com FOR UPDATE dentro de transação para impedir estouro concorrente de max_uses.
     */
    public function findByIdForStoreForUpdate(int $id, int $storeId): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM coupons WHERE id = :id AND store_id = :s LIMIT 1 FOR UPDATE");
        $stmt->execute(['id' => $id, 's' => $storeId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(int $storeId, array $data): int
    {
        $code = strtoupper(preg_replace('/[^A-Z0-9_-]/i', '', trim((string) ($data['code'] ?? ''))) ?? '');
        $codeLen = strlen($code);
        if ($codeLen < \App\Helpers\Validator::COUPON_CODE_MIN || $codeLen > \App\Helpers\Validator::COUPON_CODE_MAX) {
            throw new \InvalidArgumentException('Código do cupom deve ter entre ' . \App\Helpers\Validator::COUPON_CODE_MIN . ' e ' . \App\Helpers\Validator::COUPON_CODE_MAX . ' caracteres alfanuméricos.');
        }
        $type = ($data['type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
        $maxVal = $type === 'percent' ? 100.0 : 99999.99;
        $val = (float) \App\Helpers\Validator::decimal($data['value'] ?? null, 'valor do cupom', 0.01, $maxVal);
        $minAmt = (float) (\App\Helpers\Validator::decimal($data['min_order_amount'] ?? 0, 'pedido mínimo', 0, \App\Helpers\Validator::PRICE_MAX, false) ?? 0.0);
        $maxUses = \App\Helpers\Validator::integer($data['max_uses'] ?? null, 'limite de usos', 1, \App\Helpers\Validator::COUPON_MAX_USES, false);

        $stmt = Database::connection()->prepare("
            INSERT INTO coupons (store_id, code, type, value, min_order_amount, max_uses, expires_at, is_active)
            VALUES (:s, :code, :type, :val, :min_amt, :max_uses, :exp, :active)
        ");
        $stmt->execute([
            's' => $storeId,
            'code' => $code,
            'type' => $type,
            'val' => $val,
            'min_amt' => $minAmt,
            'max_uses' => $maxUses,
            'exp' => !empty($data['expires_at']) ? date('Y-m-d 23:59:59', strtotime((string) $data['expires_at'])) : null,
            'active' => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function toggleActive(int $id, int $storeId): void
    {
        $stmt = Database::connection()->prepare("
            UPDATE coupons SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id AND store_id = :s
        ");
        $stmt->execute(['id' => $id, 's' => $storeId]);
    }

    public function deleteForStore(int $id, int $storeId): void
    {
        Database::connection()->prepare("DELETE FROM coupons WHERE id = :id AND store_id = :s")
            ->execute(['id' => $id, 's' => $storeId]);
    }

    public function validateAndCalculate(array $coupon, float $subtotal): float
    {
        if (empty($coupon['is_active'])) {
            throw new \InvalidArgumentException('Este cupom está inativo.');
        }
        if (!empty($coupon['expires_at']) && strtotime((string) $coupon['expires_at']) < time()) {
            throw new \InvalidArgumentException('Este cupom expirou.');
        }
        if ($coupon['max_uses'] !== null && (int) $coupon['used_count'] >= (int) $coupon['max_uses']) {
            throw new \InvalidArgumentException('Este cupom atingiu o limite máximo de usos.');
        }
        if ($subtotal < (float) $coupon['min_order_amount']) {
            throw new \InvalidArgumentException('Pedido mínimo de ' . money($coupon['min_order_amount']) . ' para usar este cupom.');
        }
        if ($coupon['type'] === 'percent') {
            $discount = round($subtotal * min(100.0, (float) $coupon['value']) / 100.0, 2);
        } else {
            $discount = min($subtotal, round((float) $coupon['value'], 2));
        }
        return max(0.0, $discount);
    }
}

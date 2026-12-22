<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ShippingRepository
{
    public function listForStore(int $storeId, bool $onlyActive = false): array
    {
        $where = $onlyActive ? 'AND is_active = 1' : '';
        $stmt = Database::connection()->prepare("
            SELECT * FROM shipping_methods WHERE store_id = :s {$where} ORDER BY price ASC, id ASC
        ");
        $stmt->execute(['s' => $storeId]);
        return $stmt->fetchAll();
    }

    public function findForStore(int $id, int $storeId): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM shipping_methods WHERE id = :id AND store_id = :s LIMIT 1");
        $stmt->execute(['id' => $id, 's' => $storeId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(int $storeId, array $data): int
    {
        $type = in_array($data['type'] ?? 'fixed', ['pickup', 'local', 'fixed', 'free_above'], true) ? $data['type'] : 'fixed';
        $stmt = Database::connection()->prepare("
            INSERT INTO shipping_methods (store_id, type, name, description, price, free_above_amount, estimated_days, regions_json, is_active)
            VALUES (:s, :type, :name, :desc, :price, :free_above, :days, :regions, :active)
        ");
        $stmt->execute([
            's' => $storeId,
            'type' => $type,
            'name' => trim((string) $data['name']),
            'desc' => trim((string) ($data['description'] ?? '')) ?: null,
            'price' => $type === 'pickup' ? 0.00 : max(0, (float) ($data['price'] ?? 0)),
            'free_above' => $type === 'free_above' && ($data['free_above_amount'] ?? '') !== '' ? (float) $data['free_above_amount'] : null,
            'days' => trim((string) ($data['estimated_days'] ?? '')) ?: null,
            'regions' => !empty($data['regions']) ? json_encode(array_values(array_filter(array_map('trim', explode(',', (string) $data['regions'])))), JSON_UNESCAPED_UNICODE) : null,
            'active' => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function deleteForStore(int $id, int $storeId): void
    {
        Database::connection()->prepare("DELETE FROM shipping_methods WHERE id = :id AND store_id = :s")
            ->execute(['id' => $id, 's' => $storeId]);
    }

    public function calculateShippingCost(array $method, float $subtotal): float
    {
        if ($method['type'] === 'pickup') {
            return 0.00;
        }
        if ($method['type'] === 'free_above' && $method['free_above_amount'] !== null && $subtotal >= (float) $method['free_above_amount']) {
            return 0.00;
        }
        return round((float) $method['price'], 2);
    }
}

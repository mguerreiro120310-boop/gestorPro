<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class InventoryRepository
{
    public function listMovements(int $storeId, ?int $productId = null, int $limit = 60): array
    {
        $where = 'm.store_id = :store_id';
        if ($productId !== null && $productId > 0) {
            $where .= ' AND m.product_id = :product_id';
        }
        $stmt = Database::connection()->prepare("
            SELECT m.*, p.name AS product_name, p.sku AS product_sku, u.full_name AS user_name, o.order_number
            FROM inventory_movements m
            INNER JOIN products p ON p.id = m.product_id AND p.store_id = m.store_id
            LEFT JOIN users u ON u.id = m.user_id
            LEFT JOIN orders o ON o.id = m.order_id
            WHERE {$where}
            ORDER BY m.created_at DESC, m.id DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':store_id', $storeId, PDO::PARAM_INT);
        if ($productId !== null && $productId > 0) {
            $stmt->bindValue(':product_id', $productId, PDO::PARAM_INT);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listLowStockProducts(int $storeId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT id, name, sku, stock_quantity, low_stock_threshold, status
            FROM products
            WHERE store_id = :store_id AND stock_quantity <= low_stock_threshold
            ORDER BY stock_quantity ASC, name ASC
        ");
        $stmt->execute(['store_id' => $storeId]);
        return $stmt->fetchAll();
    }

    public function listOutOfStockProducts(int $storeId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT id, name, sku, stock_quantity, low_stock_threshold, status
            FROM products
            WHERE store_id = :store_id AND stock_quantity <= 0
            ORDER BY name ASC
        ");
        $stmt->execute(['store_id' => $storeId]);
        return $stmt->fetchAll();
    }
}

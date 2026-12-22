<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class OrderRepository
{
    public function listForStore(int $storeId, array $filters = []): array
    {
        $where = ['o.store_id = :store_id'];
        $params = ['store_id' => $storeId];

        if (!empty($filters['status'])) {
            $where[] = 'o.status = :status';
            $params['status'] = (string) $filters['status'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(o.order_number LIKE :q OR o.customer_name LIKE :q2 OR o.customer_email LIKE :q3)';
            $term = '%' . trim((string) $filters['search']) . '%';
            $params['q'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }
        if (!empty($filters['date_from'])) {
            $where[] = 'o.created_at >= :df';
            $params['df'] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $where[] = 'o.created_at <= :dt';
            $params['dt'] = $filters['date_to'] . ' 23:59:59';
        }

        $whereSql = implode(' AND ', $where);
        $stmt = Database::connection()->prepare("
            SELECT o.*,
                   (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id AND oi.store_id = o.store_id) AS items_count
            FROM orders o
            WHERE {$whereSql}
            ORDER BY o.created_at DESC, o.id DESC
            LIMIT 200
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findForStore(int $orderId, int $storeId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT * FROM orders WHERE id = :id AND store_id = :s LIMIT 1
        ");
        $stmt->execute(['id' => $orderId, 's' => $storeId]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        return $this->hydrateOrder($order);
    }

    public function findByNumberForStore(string $orderNumber, int $storeId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT * FROM orders WHERE order_number = :num AND store_id = :s LIMIT 1
        ");
        $stmt->execute(['num' => $orderNumber, 's' => $storeId]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }
        return $this->hydrateOrder($order);
    }

    private function hydrateOrder(array $order): array
    {
        $pdo = Database::connection();
        $id = (int) $order['id'];
        $storeId = (int) $order['store_id'];

        $itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = :oid AND store_id = :sid ORDER BY id ASC");
        $itemsStmt->execute(['oid' => $id, 'sid' => $storeId]);
        $order['items'] = $itemsStmt->fetchAll();

        $histStmt = $pdo->prepare("
            SELECT h.*, u.full_name AS user_name
            FROM order_status_history h
            LEFT JOIN users u ON u.id = h.user_id
            WHERE h.order_id = :oid AND h.store_id = :sid
            ORDER BY h.created_at DESC, h.id DESC
        ");
        $histStmt->execute(['oid' => $id, 'sid' => $storeId]);
        $order['history'] = $histStmt->fetchAll();

        $payStmt = $pdo->prepare("SELECT * FROM payments WHERE order_id = :oid AND store_id = :sid ORDER BY id DESC");
        $payStmt->execute(['oid' => $id, 'sid' => $storeId]);
        $order['payments'] = $payStmt->fetchAll();

        $order['shipping_address'] = !empty($order['shipping_address_json'])
            ? (json_decode((string) $order['shipping_address_json'], true) ?: [])
            : [];

        return $order;
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class CustomerRepository
{
    public function listForStore(int $storeId, ?string $search = null): array
    {
        $where = 'c.store_id = :store_id';
        $params = ['store_id' => $storeId];
        if ($search !== null && trim($search) !== '') {
            $where .= ' AND (c.name LIKE :q OR c.email LIKE :q2 OR c.phone LIKE :q3)';
            $term = '%' . trim($search) . '%';
            $params['q'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        $stmt = Database::connection()->prepare("
            SELECT c.*,
                   COUNT(o.id) AS orders_count,
                   COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN o.total ELSE 0 END), 0) AS total_spent,
                   MAX(o.created_at) AS last_order_at
            FROM customers c
            LEFT JOIN orders o ON o.customer_id = c.id AND o.store_id = c.store_id
            WHERE {$where}
            GROUP BY c.id
            ORDER BY c.created_at DESC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findForStore(int $id, int $storeId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT * FROM customers WHERE id = :id AND store_id = :store_id LIMIT 1
        ");
        $stmt->execute(['id' => $id, 'store_id' => $storeId]);
        $customer = $stmt->fetch();
        if (!$customer) {
            return null;
        }
        $addrStmt = Database::connection()->prepare("
            SELECT * FROM customer_addresses WHERE customer_id = :cid AND store_id = :sid ORDER BY is_default DESC, id DESC
        ");
        $addrStmt->execute(['cid' => $id, 'sid' => $storeId]);
        $customer['addresses'] = $addrStmt->fetchAll();

        $ordStmt = Database::connection()->prepare("
            SELECT * FROM orders WHERE customer_id = :cid AND store_id = :sid ORDER BY created_at DESC
        ");
        $ordStmt->execute(['cid' => $id, 'sid' => $storeId]);
        $customer['orders'] = $ordStmt->fetchAll();

        return $customer;
    }

    public function upsertFromCheckout(int $storeId, array $data): int
    {
        $email = mb_strtolower(trim((string) $data['email']));
        $pdo = Database::connection();

        $stmt = $pdo->prepare("SELECT id FROM customers WHERE store_id = :s AND email = :e LIMIT 1");
        $stmt->execute(['s' => $storeId, 'e' => $email]);
        $existingId = $stmt->fetchColumn();

        if ($existingId) {
            $pdo->prepare("UPDATE customers SET name = :name, phone = :phone WHERE id = :id AND store_id = :s")
                ->execute([
                    'name' => $data['name'],
                    'phone' => $data['phone'] ?? null,
                    'id' => (int) $existingId,
                    's' => $storeId,
                ]);
            $customerId = (int) $existingId;
        } else {
            $pdo->prepare("
                INSERT INTO customers (store_id, name, email, phone)
                VALUES (:s, :name, :email, :phone)
            ")->execute([
                's' => $storeId,
                'name' => $data['name'],
                'email' => $email,
                'phone' => $data['phone'] ?? null,
            ]);
            $customerId = (int) $pdo->lastInsertId();
        }

        if (!empty($data['street']) && !empty($data['city']) && !empty($data['state'])) {
            $pdo->prepare("
                INSERT INTO customer_addresses (store_id, customer_id, label, zip_code, street, number, complement, neighborhood, city, state, is_default)
                VALUES (:s, :cid, 'Entrega', :zip, :street, :num, :comp, :neigh, :city, :state, 1)
            ")->execute([
                's' => $storeId,
                'cid' => $customerId,
                'zip' => (string) ($data['zip_code'] ?? ''),
                'street' => (string) $data['street'],
                'num' => (string) ($data['number'] ?? 'S/N'),
                'comp' => $data['complement'] ?? null,
                'neigh' => $data['neighborhood'] ?? null,
                'city' => (string) $data['city'],
                'state' => strtoupper(substr((string) $data['state'], 0, 2)),
            ]);
        }

        return $customerId;
    }
}

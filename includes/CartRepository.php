<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class CartRepository
{
    public function findOrCreateCart(int $storeId, string $sessionToken): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT * FROM carts WHERE store_id = :s AND session_token = :t LIMIT 1");
        $stmt->execute(['s' => $storeId, 't' => $sessionToken]);
        $cart = $stmt->fetch();
        if ($cart) {
            return $cart;
        }
        $pdo->prepare("
            INSERT INTO carts (store_id, session_token, expires_at)
            VALUES (:s, :t, DATE_ADD(NOW(), INTERVAL 7 DAY))
        ")->execute(['s' => $storeId, 't' => $sessionToken]);

        return [
            'id' => (int) $pdo->lastInsertId(),
            'store_id' => $storeId,
            'session_token' => $sessionToken,
            'customer_id' => null,
            'coupon_id' => null,
        ];
    }

    public function getItems(int $cartId, int $storeId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT ci.*, p.name, p.slug, p.price, p.promo_price, p.stock_quantity, p.status, p.sku,
                   (SELECT pi.file_path FROM product_images pi WHERE pi.product_id = p.id AND pi.store_id = p.store_id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS image
            FROM cart_items ci
            INNER JOIN products p ON p.id = ci.product_id AND p.store_id = ci.store_id
            WHERE ci.cart_id = :cid AND ci.store_id = :sid
            ORDER BY ci.id ASC
        ");
        $stmt->execute(['cid' => $cartId, 'sid' => $storeId]);
        return $stmt->fetchAll();
    }

    public function upsertItem(int $cartId, int $storeId, int $productId, int $quantity, float $unitPrice): void
    {
        $stmt = Database::connection()->prepare("
            INSERT INTO cart_items (store_id, cart_id, product_id, quantity, unit_price)
            VALUES (:sid, :cid, :pid, :qty, :price)
            ON DUPLICATE KEY UPDATE quantity = VALUES(quantity), unit_price = VALUES(unit_price)
        ");
        $stmt->execute([
            'sid' => $storeId,
            'cid' => $cartId,
            'pid' => $productId,
            'qty' => $quantity,
            'price' => $unitPrice,
        ]);
    }

    public function removeItem(int $cartId, int $storeId, int $productId): void
    {
        Database::connection()->prepare("
            DELETE FROM cart_items WHERE cart_id = :cid AND store_id = :sid AND product_id = :pid
        ")->execute(['cid' => $cartId, 'sid' => $storeId, 'pid' => $productId]);
    }

    public function setCoupon(int $cartId, int $storeId, ?int $couponId): void
    {
        Database::connection()->prepare("
            UPDATE carts SET coupon_id = :coupon WHERE id = :cid AND store_id = :sid
        ")->execute(['coupon' => $couponId, 'cid' => $cartId, 'sid' => $storeId]);
    }

    public function clearCart(int $cartId, int $storeId): void
    {
        $pdo = Database::connection();
        $pdo->prepare("DELETE FROM cart_items WHERE cart_id = :cid AND store_id = :sid")
            ->execute(['cid' => $cartId, 'sid' => $storeId]);
        $pdo->prepare("UPDATE carts SET coupon_id = NULL WHERE id = :cid AND store_id = :sid")
            ->execute(['cid' => $cartId, 'sid' => $storeId]);
    }
}

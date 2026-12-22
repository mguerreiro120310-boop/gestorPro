<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use InvalidArgumentException;
use Throwable;

final class InventoryService
{
    public function __construct(
        private readonly AuditService $audit = new AuditService()
    ) {
    }

    /**
     * Registra entrada, saída ou ajuste manual com transação SQL + trava de linha FOR UPDATE.
     */
    public function recordManualMovement(
        int $storeId,
        int $productId,
        string $type,
        int $quantity,
        string $reason,
        ?int $userId = null
    ): array {
        if (!in_array($type, ['in', 'out', 'adjustment'], true)) {
            throw new InvalidArgumentException('Tipo de movimentação inválido.');
        }
        $reason = \App\Helpers\Validator::stringLength(
            $reason,
            'motivo da movimentação',
            \App\Helpers\Validator::INVENTORY_REASON_MIN,
            \App\Helpers\Validator::INVENTORY_REASON_MAX
        );
        if ($quantity > \App\Helpers\Validator::STOCK_MAX) {
            throw new InvalidArgumentException('A quantidade informada excede o limite máximo permitido (' . \App\Helpers\Validator::STOCK_MAX . ').');
        }

        $pdo = Database::connection();
        $startedTx = !$pdo->inTransaction();
        if ($startedTx) {
            $pdo->beginTransaction();
        }

        try {
            $stmt = $pdo->prepare("
                SELECT id, name, stock_quantity
                FROM products
                WHERE id = :id AND store_id = :s
                FOR UPDATE
            ");
            $stmt->execute(['id' => $productId, 's' => $storeId]);
            $product = $stmt->fetch();
            if (!$product) {
                throw new InvalidArgumentException('Produto não encontrado nesta loja.');
            }

            $prev = (int) $product['stock_quantity'];
            if ($type === 'in') {
                if ($quantity <= 0) {
                    throw new InvalidArgumentException('A quantidade de entrada deve ser maior que zero.');
                }
                $change = $quantity;
                $newQty = $prev + $quantity;
            } elseif ($type === 'out') {
                if ($quantity <= 0) {
                    throw new InvalidArgumentException('A quantidade de saída deve ser maior que zero.');
                }
                if ($quantity > $prev) {
                    throw new InvalidArgumentException("Estoque insuficiente para saída. Disponível: {$prev}.");
                }
                $change = -$quantity;
                $newQty = $prev - $quantity;
            } else {
                if ($quantity < 0) {
                    throw new InvalidArgumentException('O saldo ajustado não pode ser negativo.');
                }
                $newQty = $quantity;
                $change = $newQty - $prev;
            }

            $pdo->prepare("UPDATE products SET stock_quantity = :qty WHERE id = :id AND store_id = :s")
                ->execute(['qty' => $newQty, 'id' => $productId, 's' => $storeId]);

            $pdo->prepare("
                INSERT INTO inventory_movements (store_id, product_id, user_id, type, quantity_change, previous_quantity, new_quantity, reason)
                VALUES (:s, :p, :u, :type, :chg, :prev, :newq, :reason)
            ")->execute([
                's' => $storeId,
                'p' => $productId,
                'u' => $userId,
                'type' => $type,
                'chg' => $change,
                'prev' => $prev,
                'newq' => $newQty,
                'reason' => $reason,
            ]);

            if ($startedTx) {
                $pdo->commit();
            }

            $this->audit->record('inventory.movement', 'product', $productId, [
                'type' => $type,
                'previous' => $prev,
                'new' => $newQty,
                'reason' => $reason,
            ], null, $storeId, $userId);

            return ['previous' => $prev, 'new' => $newQty, 'change' => $change];
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Baixa estoque durante a criação de pedido (deve ser chamado dentro de transação ativa).
     */
    public function deductForOrder(int $storeId, int $productId, int $quantity, int $orderId, string $orderNumber): void
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantidade do item inválida.');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT id, name, stock_quantity, status FROM products WHERE id = :id AND store_id = :s FOR UPDATE");
        $stmt->execute(['id' => $productId, 's' => $storeId]);
        $product = $stmt->fetch();

        if (!$product || $product['status'] !== 'active') {
            throw new InvalidArgumentException('Um dos produtos do carrinho não está mais disponível.');
        }

        $prev = (int) $product['stock_quantity'];
        if ($quantity > $prev) {
            throw new InvalidArgumentException("Estoque insuficiente para \"{$product['name']}\". Disponível: {$prev} unidade(s).");
        }

        $newQty = $prev - $quantity;
        $pdo->prepare("UPDATE products SET stock_quantity = :qty WHERE id = :id AND store_id = :s")
            ->execute(['qty' => $newQty, 'id' => $productId, 's' => $storeId]);

        $pdo->prepare("
            INSERT INTO inventory_movements (store_id, product_id, order_id, type, quantity_change, previous_quantity, new_quantity, reason)
            VALUES (:s, :p, :oid, 'order_sale', :chg, :prev, :newq, :reason)
        ")->execute([
            's' => $storeId,
            'p' => $productId,
            'oid' => $orderId,
            'chg' => -$quantity,
            'prev' => $prev,
            'newq' => $newQty,
            'reason' => 'Baixa automática do pedido ' . $orderNumber,
        ]);
    }

    /**
     * Estorna estoque quando um pedido é cancelado (dentro de transação).
     */
    public function restoreForCancelledOrder(int $storeId, int $orderId, string $orderNumber, ?int $userId = null): void
    {
        $pdo = Database::connection();
        $itemsStmt = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = :oid AND store_id = :s");
        $itemsStmt->execute(['oid' => $orderId, 's' => $storeId]);
        $items = $itemsStmt->fetchAll();

        foreach ($items as $item) {
            if (empty($item['product_id'])) {
                continue;
            }
            $pid = (int) $item['product_id'];
            $qty = (int) $item['quantity'];

            $pStmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = :id AND store_id = :s FOR UPDATE");
            $pStmt->execute(['id' => $pid, 's' => $storeId]);
            $prev = $pStmt->fetchColumn();
            if ($prev === false) {
                continue;
            }
            $prev = (int) $prev;
            $newQty = $prev + $qty;

            $pdo->prepare("UPDATE products SET stock_quantity = :q WHERE id = :id AND store_id = :s")
                ->execute(['q' => $newQty, 'id' => $pid, 's' => $storeId]);

            $pdo->prepare("
                INSERT INTO inventory_movements (store_id, product_id, user_id, order_id, type, quantity_change, previous_quantity, new_quantity, reason)
                VALUES (:s, :p, :u, :oid, 'order_cancel', :chg, :prev, :newq, :reason)
            ")->execute([
                's' => $storeId,
                'p' => $pid,
                'u' => $userId,
                'oid' => $orderId,
                'chg' => $qty,
                'prev' => $prev,
                'newq' => $newQty,
                'reason' => 'Estorno por cancelamento do pedido ' . $orderNumber,
            ]);
        }
    }
}

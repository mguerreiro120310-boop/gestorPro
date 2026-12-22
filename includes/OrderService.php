<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\CartRepository;
use App\Repositories\CouponRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ShippingRepository;
use App\Services\PaymentGateway\PaymentService;
use InvalidArgumentException;
use Throwable;

final class OrderService
{
    public const VALID_STATUSES = [
        'awaiting_payment',
        'payment_approved',
        'preparing',
        'shipped',
        'delivered',
        'cancelled',
    ];

    public function __construct(
        private readonly CartService $cartService = new CartService(),
        private readonly CartRepository $carts = new CartRepository(),
        private readonly CustomerRepository $customers = new CustomerRepository(),
        private readonly ShippingRepository $shipping = new ShippingRepository(),
        private readonly CouponRepository $coupons = new CouponRepository(),
        private readonly InventoryService $inventory = new InventoryService(),
        private readonly OrderRepository $orders = new OrderRepository(),
        private readonly PaymentService $paymentService = new PaymentService(),
        private readonly AuditService $audit = new AuditService()
    ) {
    }

    /**
     * Cria pedido de checkout (inclusive visitante) dentro de uma transação SQL atômica:
     * valida itens, trava e baixa estoque, aplica cupom/frete, cria pedido + itens + histórico e inicia pagamento.
     */
    public function createOrderFromCart(array $store, array $input, ?string $cartTokenOverride = null): array
    {
        $storeId = (int) $store['id'];
        $summary = $this->cartService->getSummary($storeId, $cartTokenOverride);
        if ($summary['items'] === []) {
            throw new InvalidArgumentException('Seu carrinho está vazio.');
        }

        $name = \App\Helpers\Validator::stringLength((string) ($input['customer_name'] ?? ''), 'nome completo', \App\Helpers\Validator::NAME_MIN, \App\Helpers\Validator::NAME_MAX);
        $email = \App\Helpers\Validator::email((string) ($input['customer_email'] ?? ''), 'e-mail');
        $phone = \App\Helpers\Validator::phone((string) ($input['customer_phone'] ?? ''), false, 'telefone') ?? '';
        $shippingMethodId = (int) ($input['shipping_method_id'] ?? 0);
        $paymentMethod = (string) ($input['payment_method'] ?? 'pix');
        $notes = \App\Helpers\Validator::stringLength((string) ($input['notes'] ?? ''), 'observações', 0, \App\Helpers\Validator::NOTES_MAX, false);

        if (!in_array($paymentMethod, ['pix', 'credit_card', 'boleto'], true)) {
            throw new InvalidArgumentException('Forma de pagamento inválida.');
        }

        $shipMethod = $this->shipping->findForStore($shippingMethodId, $storeId);
        if ($shipMethod === null || empty($shipMethod['is_active'])) {
            throw new InvalidArgumentException('Selecione uma forma de entrega válida.');
        }

        $isDelivery = $shipMethod['type'] !== 'pickup';
        $address = [
            'zip_code' => \App\Helpers\Validator::cep((string) ($input['zip_code'] ?? ''), $isDelivery),
            'street' => \App\Helpers\Validator::stringLength((string) ($input['street'] ?? ''), 'rua/avenida', $isDelivery ? 2 : 0, \App\Helpers\Validator::STREET_MAX, $isDelivery),
            'number' => \App\Helpers\Validator::stringLength((string) ($input['number'] ?? ''), 'número', 0, \App\Helpers\Validator::NUMBER_MAX, false) ?: ($isDelivery ? 'S/N' : ''),
            'complement' => \App\Helpers\Validator::stringLength((string) ($input['complement'] ?? ''), 'complemento', 0, \App\Helpers\Validator::COMPLEMENT_MAX, false),
            'neighborhood' => \App\Helpers\Validator::stringLength((string) ($input['neighborhood'] ?? ''), 'bairro', 0, \App\Helpers\Validator::NEIGHBORHOOD_MAX, false),
            'city' => \App\Helpers\Validator::stringLength((string) ($input['city'] ?? ''), 'cidade', $isDelivery ? 2 : 0, \App\Helpers\Validator::CITY_MAX, $isDelivery),
            'state' => \App\Helpers\Validator::uf((string) ($input['state'] ?? ''), $isDelivery),
        ];

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $customerId = $this->customers->upsertFromCheckout($storeId, [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
            ] + $address);

            // Recalcula subtotal diretamente dos preços reais do banco
            $subtotal = 0.0;
            $preparedItems = [];
            foreach ($summary['items'] as $it) {
                $unit = ProductRepository::effectivePrice($it);
                $qty = (int) $it['quantity'];
                $lineTotal = round($unit * $qty, 2);
                $subtotal = round($subtotal + $lineTotal, 2);
                $preparedItems[] = [
                    'product_id' => (int) $it['product_id'],
                    'product_name' => (string) $it['name'],
                    'sku' => $it['sku'] ?? null,
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'total_price' => $lineTotal,
                ];
            }

            $discount = 0.0;
            $couponId = null;
            $couponCode = null;
            if ($summary['coupon'] !== null) {
                // Trava a linha do cupom com FOR UPDATE dentro da transação para impedir corrida de max_uses
                $couponFresh = $this->coupons->findByIdForStoreForUpdate((int) $summary['coupon']['id'], $storeId);
                if ($couponFresh !== null) {
                    $discount = $this->coupons->validateAndCalculate($couponFresh, $subtotal);
                    $couponId = (int) $couponFresh['id'];
                    $couponCode = (string) $couponFresh['code'];
                }
            }

            $shippingTotal = $this->shipping->calculateShippingCost($shipMethod, $subtotal);
            $grandTotal = max(0.0, round($subtotal - $discount + $shippingTotal, 2));
            $orderNumber = 'GP-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $publicToken = bin2hex(random_bytes(24));

            $stmtOrder = $pdo->prepare("
                INSERT INTO orders (
                    store_id, customer_id, order_number, public_token, status, subtotal, discount_total, shipping_total, total,
                    payment_method, payment_status, shipping_method_id, shipping_method_name,
                    shipping_address_json, customer_name, customer_email, customer_phone, coupon_code, notes
                ) VALUES (
                    :store_id, :customer_id, :order_number, :public_token, 'awaiting_payment', :subtotal, :discount, :shipping, :total,
                    :pay_method, 'pending', :ship_id, :ship_name,
                    :addr_json, :cname, :cemail, :cphone, :coupon_code, :notes
                )
            ");
            $stmtOrder->execute([
                'store_id' => $storeId,
                'customer_id' => $customerId,
                'order_number' => $orderNumber,
                'public_token' => $publicToken,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping' => $shippingTotal,
                'total' => $grandTotal,
                'pay_method' => $paymentMethod,
                'ship_id' => (int) $shipMethod['id'],
                'ship_name' => (string) $shipMethod['name'],
                'addr_json' => json_encode($address, JSON_UNESCAPED_UNICODE),
                'cname' => $name,
                'cemail' => $email,
                'cphone' => $phone !== '' ? $phone : null,
                'coupon_code' => $couponCode,
                'notes' => $notes !== '' ? $notes : null,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare("
                INSERT INTO order_items (store_id, order_id, product_id, product_name, sku, quantity, unit_price, total_price)
                VALUES (:s, :oid, :pid, :pname, :sku, :qty, :unit, :tot)
            ");

            foreach ($preparedItems as $pItem) {
                // Valida e baixa estoque com FOR UPDATE (impede venda maior que estoque disponível)
                $this->inventory->deductForOrder($storeId, $pItem['product_id'], $pItem['quantity'], $orderId, $orderNumber);

                $itemStmt->execute([
                    's' => $storeId,
                    'oid' => $orderId,
                    'pid' => $pItem['product_id'],
                    'pname' => $pItem['product_name'],
                    'sku' => $pItem['sku'],
                    'qty' => $pItem['quantity'],
                    'unit' => $pItem['unit_price'],
                    'tot' => $pItem['total_price'],
                ]);
            }

            if ($couponId !== null && $discount > 0) {
                $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = :id AND store_id = :s")
                    ->execute(['id' => $couponId, 's' => $storeId]);
                $pdo->prepare("
                    INSERT INTO coupon_redemptions (store_id, coupon_id, order_id, customer_id, discount_amount)
                    VALUES (:s, :cid, :oid, :cust, :disc)
                ")->execute([
                    's' => $storeId,
                    'cid' => $couponId,
                    'oid' => $orderId,
                    'cust' => $customerId,
                    'disc' => $discount,
                ]);
            }

            $pdo->prepare("
                INSERT INTO order_status_history (store_id, order_id, from_status, to_status, comment)
                VALUES (:s, :oid, NULL, 'awaiting_payment', 'Pedido realizado na loja virtual.')
            ")->execute(['s' => $storeId, 'oid' => $orderId]);

            $this->carts->clearCart((int) $summary['cart']['id'], $storeId);

            $pdo->commit();

            $order = $this->orders->findForStore($orderId, $storeId);
            if ($order !== null) {
                $this->paymentService->initiateOrderPayment($order, $store);
                $order = $this->orders->findForStore($orderId, $storeId);
            }

            $this->audit->record('order.created', 'order', $orderId, ['order_number' => $orderNumber, 'total' => $grandTotal], null, $storeId);

            return $order ?? ['id' => $orderId, 'order_number' => $orderNumber];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateStatus(int $orderId, int $storeId, string $newStatus, string $comment = '', ?int $userId = null): void
    {
        if (!in_array($newStatus, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Status de pedido inválido.');
        }

        $order = $this->orders->findForStore($orderId, $storeId);
        if ($order === null) {
            throw new InvalidArgumentException('Pedido não encontrado nesta loja.');
        }

        $oldStatus = (string) $order['status'];
        if ($oldStatus === $newStatus) {
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $paymentStatus = (string) $order['payment_status'];
            if ($newStatus === 'cancelled') {
                $paymentStatus = 'cancelled';
                if ($oldStatus !== 'cancelled') {
                    $this->inventory->restoreForCancelledOrder($storeId, $orderId, (string) $order['order_number'], $userId);
                }
            } elseif ($newStatus === 'payment_approved' && $paymentStatus === 'pending') {
                $paymentStatus = 'approved';
            }

            $pdo->prepare("UPDATE orders SET status = :st, payment_status = :ps WHERE id = :id AND store_id = :s")
                ->execute(['st' => $newStatus, 'ps' => $paymentStatus, 'id' => $orderId, 's' => $storeId]);

            $pdo->prepare("
                INSERT INTO order_status_history (store_id, order_id, user_id, from_status, to_status, comment)
                VALUES (:s, :oid, :uid, :from, :to, :comment)
            ")->execute([
                's' => $storeId,
                'oid' => $orderId,
                'uid' => $userId,
                'from' => $oldStatus,
                'to' => $newStatus,
                'comment' => trim($comment) !== '' ? trim($comment) : 'Status atualizado pelo painel administrativo.',
            ]);

            $pdo->commit();

            $this->audit->record('order.status_updated', 'order', $orderId, [
                'from' => $oldStatus,
                'to' => $newStatus,
            ], null, $storeId, $userId);
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

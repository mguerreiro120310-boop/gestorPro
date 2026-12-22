<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Session;
use App\Repositories\CartRepository;
use App\Repositories\CouponRepository;
use App\Repositories\ProductRepository;
use InvalidArgumentException;

final class CartService
{
    public function __construct(
        private readonly CartRepository $carts = new CartRepository(),
        private readonly ProductRepository $products = new ProductRepository(),
        private readonly CouponRepository $coupons = new CouponRepository()
    ) {
    }

    public function getSessionToken(int $storeId): string
    {
        $key = 'cart_token_store_' . $storeId;
        $token = (string) (Session::get($key) ?? '');
        if ($token === '') {
            $token = bin2hex(random_bytes(24));
            Session::set($key, $token);
        }
        return $token;
    }

    public function getSummary(int $storeId, ?string $tokenOverride = null): array
    {
        $token = $tokenOverride ?? $this->getSessionToken($storeId);
        $cart = $this->carts->findOrCreateCart($storeId, $token);
        $items = $this->carts->getItems((int) $cart['id'], $storeId);

        $subtotal = 0.0;
        $totalItems = 0;
        $cleanItems = [];

        foreach ($items as $item) {
            $unitPrice = ProductRepository::effectivePrice($item);
            $qty = (int) $item['quantity'];
            $lineTotal = round($unitPrice * $qty, 2);
            $subtotal = round($subtotal + $lineTotal, 2);
            $totalItems += $qty;
            $item['effective_price'] = $unitPrice;
            $item['line_total'] = $lineTotal;
            $cleanItems[] = $item;
        }

        $discount = 0.0;
        $coupon = null;
        if (!empty($cart['coupon_id']) && $subtotal > 0) {
            $found = $this->coupons->findByIdForStore((int) $cart['coupon_id'], $storeId);
            if ($found !== null) {
                try {
                    $discount = $this->coupons->validateAndCalculate($found, $subtotal);
                    $coupon = $found;
                } catch (\Throwable) {
                    $this->carts->setCoupon((int) $cart['id'], $storeId, null);
                }
            }
        }

        return [
            'cart' => $cart,
            'items' => $cleanItems,
            'total_items' => $totalItems,
            'subtotal' => $subtotal,
            'coupon' => $coupon,
            'discount' => $discount,
            'total_without_shipping' => max(0.0, round($subtotal - $discount, 2)),
        ];
    }

    public function addItem(int $storeId, int $productId, int $quantity = 1, ?string $tokenOverride = null): array
    {
        if ($quantity < 1 || $quantity > \App\Helpers\Validator::CART_QTY_MAX) {
            throw new InvalidArgumentException('A quantidade por item deve estar entre 1 e ' . \App\Helpers\Validator::CART_QTY_MAX . ' unidades.');
        }

        $product = $this->products->findForStore($productId, $storeId);
        if ($product === null || $product['status'] !== 'active') {
            throw new InvalidArgumentException('Produto indisponível nesta loja.');
        }

        $token = $tokenOverride ?? $this->getSessionToken($storeId);
        $cart = $this->carts->findOrCreateCart($storeId, $token);
        $items = $this->carts->getItems((int) $cart['id'], $storeId);

        $existingQty = 0;
        foreach ($items as $it) {
            if ((int) $it['product_id'] === $productId) {
                $existingQty = (int) $it['quantity'];
                break;
            }
        }

        $desiredQty = $existingQty + $quantity;
        if ($desiredQty > \App\Helpers\Validator::CART_QTY_MAX) {
            throw new InvalidArgumentException('Limite máximo de ' . \App\Helpers\Validator::CART_QTY_MAX . ' unidades por item no carrinho.');
        }
        if ($desiredQty > (int) $product['stock_quantity']) {
            throw new InvalidArgumentException("Estoque disponível insuficiente. Restam apenas {$product['stock_quantity']} unidade(s).");
        }

        $unitPrice = ProductRepository::effectivePrice($product);
        $this->carts->upsertItem((int) $cart['id'], $storeId, $productId, $desiredQty, $unitPrice);

        return $this->getSummary($storeId, $token);
    }

    public function updateItemQuantity(int $storeId, int $productId, int $quantity, ?string $tokenOverride = null): array
    {
        $token = $tokenOverride ?? $this->getSessionToken($storeId);
        $cart = $this->carts->findOrCreateCart($storeId, $token);

        if ($quantity <= 0) {
            $this->carts->removeItem((int) $cart['id'], $storeId, $productId);
            return $this->getSummary($storeId, $token);
        }

        if ($quantity > \App\Helpers\Validator::CART_QTY_MAX) {
            throw new InvalidArgumentException('Limite máximo de ' . \App\Helpers\Validator::CART_QTY_MAX . ' unidades por item no carrinho.');
        }

        $product = $this->products->findForStore($productId, $storeId);
        if ($product === null || $product['status'] !== 'active') {
            $this->carts->removeItem((int) $cart['id'], $storeId, $productId);
            throw new InvalidArgumentException('Produto removido pois não está mais disponível.');
        }

        if ($quantity > (int) $product['stock_quantity']) {
            throw new InvalidArgumentException("Quantidade acima do estoque disponível ({$product['stock_quantity']} unidade(s)).");
        }

        $unitPrice = ProductRepository::effectivePrice($product);
        $this->carts->upsertItem((int) $cart['id'], $storeId, $productId, $quantity, $unitPrice);

        return $this->getSummary($storeId, $token);
    }

    public function removeItem(int $storeId, int $productId, ?string $tokenOverride = null): array
    {
        $token = $tokenOverride ?? $this->getSessionToken($storeId);
        $cart = $this->carts->findOrCreateCart($storeId, $token);
        $this->carts->removeItem((int) $cart['id'], $storeId, $productId);
        return $this->getSummary($storeId, $token);
    }

    public function applyCoupon(int $storeId, string $code, ?string $tokenOverride = null): array
    {
        $token = $tokenOverride ?? $this->getSessionToken($storeId);
        $summary = $this->getSummary($storeId, $token);

        if ($summary['subtotal'] <= 0) {
            throw new InvalidArgumentException('Adicione itens ao carrinho antes de aplicar um cupom.');
        }

        $coupon = $this->coupons->findByCode($storeId, $code);
        if ($coupon === null) {
            throw new InvalidArgumentException('Cupom não encontrado.');
        }

        $this->coupons->validateAndCalculate($coupon, $summary['subtotal']);
        $this->carts->setCoupon((int) $summary['cart']['id'], $storeId, (int) $coupon['id']);

        return $this->getSummary($storeId, $token);
    }

    public function removeCoupon(int $storeId, ?string $tokenOverride = null): void
    {
        $token = $tokenOverride ?? $this->getSessionToken($storeId);
        $cart = $this->carts->findOrCreateCart($storeId, $token);
        $this->carts->setCoupon((int) $cart['id'], $storeId, null);
    }
}

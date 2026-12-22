<?php

declare(strict_types=1);

namespace App\Controllers\Storefront;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ShippingRepository;
use App\Services\CartService;
use App\Services\OrderService;
use InvalidArgumentException;

final class CheckoutController
{
    public function __construct(
        private readonly CartService $cart = new CartService(),
        private readonly ShippingRepository $shipping = new ShippingRepository(),
        private readonly CategoryRepository $categories = new CategoryRepository(),
        private readonly OrderService $orderService = new OrderService(),
        private readonly OrderRepository $orders = new OrderRepository()
    ) {
    }

    public function show(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        if (store_customer($storeId) === null) {
            Session::flash('warning', 'Faça login na sua conta de cliente para finalizar a compra.');
            return Response::redirect(store_url($store, 'entrar'));
        }
        $summary = $this->cart->getSummary($storeId);

        if ($summary['items'] === []) {
            Session::flash('warning', 'Seu carrinho está vazio. Adicione produtos antes de finalizar a compra.');
            return Response::redirect(store_url($store, 'catalogo'));
        }

        $methods = $this->shipping->listForStore($storeId, true);
        foreach ($methods as &$m) {
            $m['calculated_cost'] = $this->shipping->calculateShippingCost($m, $summary['subtotal']);
        }

        return View::render('loja_checkout', [
            'title' => 'Finalizar compra — ' . $store['name'],
            'store' => $store,
            'categories' => $this->categories->listForStore($storeId, true),
            'cartSummary' => $summary,
            'shippingMethods' => $methods,
        ], 'storefront');
    }

    public function placeOrder(Request $request): Response
    {
        $store = TenantContext::store();
        if (store_customer((int) $store['id']) === null) {
            Session::flash('warning', 'Faça login na sua conta de cliente para finalizar a compra.');
            return Response::redirect(store_url($store, 'entrar'));
        }

        try {
            $order = $this->orderService->createOrderFromCart($store, $request->post());
            $tokens = Session::get('order_tokens', []);
            if (!is_array($tokens)) {
                $tokens = [];
            }
            $tokens[$order['order_number']] = $order['public_token'] ?? '';
            Session::set('order_tokens', $tokens);

            Session::flash('success', 'Pedido ' . $order['order_number'] . ' registrado com sucesso!');
            $url = store_url($store, 'pedido/' . $order['order_number']) . '?token=' . urlencode((string) ($order['public_token'] ?? ''));
            return Response::redirect($url);
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect(store_url($store, 'checkout'));
        }
    }

    public function confirmation(Request $request, array $params): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        $orderNumber = (string) ($params['orderNumber'] ?? '');

        $order = $this->orders->findByNumberForStore($orderNumber, $storeId);
        if ($order === null) {
            return new Response(
                View::render('erro_404', [
                    'title' => 'Pedido não encontrado — ' . $store['name'],
                    'store' => $store,
                    'categories' => $this->categories->listForStore($storeId, true),
                    'cartSummary' => $this->cart->getSummary($storeId),
                    'message' => 'Não encontramos este pedido nesta loja.',
                ], 'storefront')->body(),
                404
            );
        }

        // Proteção LGPD: exige token criptográfico válido na URL ou na sessão do comprador
        $sessionTokens = Session::get('order_tokens', []);
        $providedToken = trim((string) ($request->query('token') ?: (is_array($sessionTokens) ? ($sessionTokens[$orderNumber] ?? '') : '')));
        $expectedToken = (string) ($order['public_token'] ?? '');

        if ($expectedToken === '' || $providedToken === '' || !hash_equals($expectedToken, $providedToken)) {
            return new Response(
                View::render('erro_403', [
                    'title' => 'Acesso protegido — ' . $store['name'],
                    'store' => $store,
                    'categories' => $this->categories->listForStore($storeId, true),
                    'cartSummary' => $this->cart->getSummary($storeId),
                    'message' => 'Por segurança e privacidade (LGPD), os dados deste pedido só podem ser acessados pelo link exclusivo gerado no momento da compra.',
                ], 'storefront')->body(),
                403
            );
        }

        return View::render('loja_pedido_confirmado', [
            'title' => 'Pedido ' . $order['order_number'] . ' — ' . $store['name'],
            'store' => $store,
            'categories' => $this->categories->listForStore($storeId, true),
            'cartSummary' => $this->cart->getSummary($storeId),
            'order' => $order,
        ], 'storefront');
    }
}

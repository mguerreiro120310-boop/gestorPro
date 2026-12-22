<?php

declare(strict_types=1);

namespace App\Controllers\Storefront;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Services\CartService;
use InvalidArgumentException;

final class CartController
{
    public function __construct(
        private readonly CartService $cart = new CartService(),
        private readonly CategoryRepository $categories = new CategoryRepository()
    ) {
    }

    public function show(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        if (store_customer($storeId) === null) {
            Session::flash('warning', 'Faça login ou crie sua conta de cliente para acessar o carrinho e comprar.');
            return Response::redirect(store_url($store, 'entrar'));
        }

        return View::render('loja_carrinho', [
            'title' => 'Carrinho — ' . $store['name'],
            'store' => $store,
            'categories' => $this->categories->listForStore($storeId, true),
            'cartSummary' => $this->cart->getSummary($storeId),
        ], 'storefront');
    }

    public function add(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        if (store_customer($storeId) === null) {
            Session::flash('warning', 'Entre na sua conta de cliente (ou crie uma grátis) para adicionar produtos ao carrinho.');
            return Response::redirect(store_url($store, 'entrar'));
        }
        $productId = (int) $request->post('product_id', 0);
        $qty = max(1, (int) $request->post('quantity', 1));

        try {
            $this->cart->addItem($storeId, $productId, $qty);
            Session::flash('success', 'Produto adicionado ao carrinho!');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }

        return Response::redirect(store_url($store, 'carrinho'));
    }

    public function update(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        $productId = (int) $request->post('product_id', 0);
        $qty = (int) $request->post('quantity', 0);

        try {
            $this->cart->updateItemQuantity($storeId, $productId, $qty);
            Session::flash('success', 'Quantidade atualizada.');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }

        return Response::redirect(store_url($store, 'carrinho'));
    }

    public function remove(Request $request): Response
    {
        $store = TenantContext::store();
        $this->cart->removeItem(TenantContext::storeId(), (int) $request->post('product_id', 0));
        Session::flash('success', 'Item removido do carrinho.');
        return Response::redirect(store_url($store, 'carrinho'));
    }

    public function applyCoupon(Request $request): Response
    {
        $store = TenantContext::store();
        try {
            $this->cart->applyCoupon(TenantContext::storeId(), (string) $request->post('code', ''));
            Session::flash('success', 'Cupom aplicado ao seu carrinho!');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect(store_url($store, 'carrinho'));
    }

    public function removeCoupon(Request $request): Response
    {
        $store = TenantContext::store();
        $this->cart->removeCoupon(TenantContext::storeId());
        Session::flash('info', 'Cupom removido.');
        return Response::redirect(store_url($store, 'carrinho'));
    }
}

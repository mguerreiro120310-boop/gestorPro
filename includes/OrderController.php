<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use InvalidArgumentException;

final class OrderController
{
    public function __construct(
        private readonly OrderRepository $orders = new OrderRepository(),
        private readonly OrderService $orderService = new OrderService()
    ) {
    }

    public function index(Request $request): Response
    {
        $filters = [
            'status' => $request->query('status', ''),
            'search' => $request->query('q', ''),
            'date_from' => $request->query('de', ''),
            'date_to' => $request->query('ate', ''),
        ];
        $list = $this->orders->listForStore(TenantContext::storeId(), $filters);

        return View::render('painel_pedidos', [
            'title' => 'Pedidos — GestorPro',
            'pageTitle' => 'Pedidos',
            'store' => TenantContext::store(),
            'orders' => $list,
            'filters' => $filters,
        ], 'admin');
    }

    public function show(Request $request, array $params): Response
    {
        $order = $this->orders->findForStore((int) ($params['id'] ?? 0), TenantContext::storeId());
        if ($order === null) {
            Session::flash('error', 'Pedido não encontrado.');
            return Response::redirect('/painel/pedidos');
        }

        return View::render('painel_pedido_detalhe', [
            'title' => 'Pedido ' . $order['order_number'] . ' — GestorPro',
            'pageTitle' => 'Pedido ' . $order['order_number'],
            'store' => TenantContext::store(),
            'order' => $order,
        ], 'admin');
    }

    public function updateStatus(Request $request, array $params): Response
    {
        $id = (int) ($params['id'] ?? 0);
        try {
            $this->orderService->updateStatus(
                $id,
                TenantContext::storeId(),
                (string) $request->post('status', ''),
                (string) $request->post('comment', ''),
                TenantContext::userId()
            );
            Session::flash('success', 'Status do pedido atualizado e registrado no histórico.');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/painel/pedidos/' . $id);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\InventoryRepository;
use App\Repositories\ProductRepository;
use App\Services\InventoryService;
use InvalidArgumentException;

final class InventoryController
{
    public function __construct(
        private readonly InventoryRepository $inventoryRepo = new InventoryRepository(),
        private readonly InventoryService $inventoryService = new InventoryService(),
        private readonly ProductRepository $products = new ProductRepository()
    ) {
    }

    public function index(Request $request): Response
    {
        $storeId = TenantContext::storeId();
        $productFilter = (int) $request->query('produto', 0);

        return View::render('painel_estoque', [
            'title' => 'Controle de Estoque — GestorPro',
            'pageTitle' => 'Controle de estoque',
            'store' => TenantContext::store(),
            'allProducts' => $this->products->listForStore($storeId, [], 1, 200)['items'],
            'lowStock' => $this->inventoryRepo->listLowStockProducts($storeId),
            'outOfStock' => $this->inventoryRepo->listOutOfStockProducts($storeId),
            'movements' => $this->inventoryRepo->listMovements($storeId, $productFilter > 0 ? $productFilter : null, 80),
            'productFilter' => $productFilter,
        ], 'admin');
    }

    public function move(Request $request): Response
    {
        try {
            $res = $this->inventoryService->recordManualMovement(
                TenantContext::storeId(),
                (int) $request->post('product_id', 0),
                (string) $request->post('type', 'in'),
                (int) $request->post('quantity', 0),
                (string) $request->post('reason', ''),
                TenantContext::userId()
            );
            Session::flash('success', "Estoque atualizado com sucesso: de {$res['previous']} para {$res['new']} unidade(s).");
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }

        return Response::redirect('/painel/estoque');
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\CustomerRepository;

final class CustomerController
{
    public function __construct(
        private readonly CustomerRepository $customers = new CustomerRepository()
    ) {
    }

    public function index(Request $request): Response
    {
        $search = (string) $request->query('q', '');
        $list = $this->customers->listForStore(TenantContext::storeId(), $search);

        return View::render('painel_clientes', [
            'title' => 'Clientes — GestorPro',
            'pageTitle' => 'Clientes',
            'store' => TenantContext::store(),
            'customers' => $list,
            'search' => $search,
        ], 'admin');
    }

    public function show(Request $request, array $params): Response
    {
        $customer = $this->customers->findForStore((int) ($params['id'] ?? 0), TenantContext::storeId());
        if ($customer === null) {
            Session::flash('error', 'Cliente não encontrado.');
            return Response::redirect('/painel/clientes');
        }

        return View::render('painel_cliente_detalhe', [
            'title' => $customer['name'] . ' — Clientes',
            'pageTitle' => 'Ficha do cliente',
            'store' => TenantContext::store(),
            'customer' => $customer,
        ], 'admin');
    }
}

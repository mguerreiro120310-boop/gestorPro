<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\InventoryRepository;
use App\Repositories\ReportRepository;

final class ReportController
{
    public function __construct(
        private readonly ReportRepository $reports = new ReportRepository(),
        private readonly InventoryRepository $inventory = new InventoryRepository()
    ) {
    }

    public function index(Request $request): Response
    {
        $storeId = TenantContext::storeId();
        $fromDate = (string) ($request->query('de') ?: date('Y-m-d', strtotime('-30 days')));
        $toDate = (string) ($request->query('ate') ?: date('Y-m-d'));

        return View::render('painel_relatorios', [
            'title' => 'Relatórios — GestorPro',
            'pageTitle' => 'Relatórios',
            'store' => TenantContext::store(),
            'summary' => $this->reports->getDashboardSummary($storeId, $fromDate, $toDate),
            'lowStock' => $this->inventory->listLowStockProducts($storeId),
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ], 'admin');
    }

    public function exportCsv(Request $request): Response
    {
        $store = TenantContext::store();
        $fromDate = (string) ($request->query('de') ?: date('Y-m-d', strtotime('-30 days')));
        $toDate = (string) ($request->query('ate') ?: date('Y-m-d'));

        $orders = $this->reports->getOrdersForExport(TenantContext::storeId(), $fromDate, $toDate);
        $headers = ['Pedido', 'Data', 'Cliente', 'E-mail', 'Status', 'Pagamento', 'Status Pagamento', 'Subtotal', 'Desconto', 'Frete', 'Total'];
        $rows = [];
        foreach ($orders as $o) {
            $rows[] = [
                $o['order_number'],
                format_date_br((string) $o['created_at']),
                $o['customer_name'],
                $o['customer_email'],
                order_status_meta((string) $o['status'])['label'],
                strtoupper((string) $o['payment_method']),
                $o['payment_status'],
                number_format((float) $o['subtotal'], 2, ',', '.'),
                number_format((float) $o['discount_total'], 2, ',', '.'),
                number_format((float) $o['shipping_total'], 2, ',', '.'),
                number_format((float) $o['total'], 2, ',', '.'),
            ];
        }

        $filename = 'relatorio-vendas-' . $store['slug'] . '-' . $fromDate . '-a-' . $toDate . '.csv';
        return Response::csv($filename, $headers, $rows);
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ReportRepository
{
    public function getDashboardSummary(int $storeId, string $fromDate, string $toDate): array
    {
        $pdo = Database::connection();
        $from = $fromDate . ' 00:00:00';
        $to = $toDate . ' 23:59:59';

        // KPIs de vendas no período
        $stmt = $pdo->prepare("
            SELECT
                COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total ELSE 0 END), 0) AS gross_revenue,
                COALESCE(SUM(CASE WHEN status IN ('payment_approved', 'preparing', 'shipped', 'delivered') THEN total ELSE 0 END), 0) AS paid_revenue,
                COALESCE(AVG(CASE WHEN status != 'cancelled' THEN total ELSE NULL END), 0) AS average_ticket,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_orders
            FROM orders
            WHERE store_id = :s AND created_at BETWEEN :from AND :to
        ");
        $stmt->execute(['s' => $storeId, 'from' => $from, 'to' => $to]);
        $sales = $stmt->fetch() ?: [];

        // Produtos & estoque
        $prodStmt = $pdo->prepare("
            SELECT
                COUNT(*) AS total_products,
                SUM(CASE WHEN stock_quantity <= low_stock_threshold THEN 1 ELSE 0 END) AS low_stock_count,
                SUM(CASE WHEN stock_quantity <= 0 THEN 1 ELSE 0 END) AS out_of_stock_count
            FROM products
            WHERE store_id = :s
        ");
        $prodStmt->execute(['s' => $storeId]);
        $products = $prodStmt->fetch() ?: [];

        // Clientes
        $custStmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE store_id = :s");
        $custStmt->execute(['s' => $storeId]);
        $customersCount = (int) $custStmt->fetchColumn();

        // Evolução diária de vendas
        $dailyStmt = $pdo->prepare("
            SELECT DATE(created_at) AS day,
                   COUNT(*) AS orders_count,
                   COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total ELSE 0 END), 0) AS revenue
            FROM orders
            WHERE store_id = :s AND created_at BETWEEN :from AND :to
            GROUP BY DATE(created_at)
            ORDER BY day ASC
        ");
        $dailyStmt->execute(['s' => $storeId, 'from' => $from, 'to' => $to]);
        $dailySeries = $dailyStmt->fetchAll();

        // Pedidos por status
        $statusStmt = $pdo->prepare("
            SELECT status, COUNT(*) AS qty
            FROM orders
            WHERE store_id = :s AND created_at BETWEEN :from AND :to
            GROUP BY status
        ");
        $statusStmt->execute(['s' => $storeId, 'from' => $from, 'to' => $to]);
        $byStatus = $statusStmt->fetchAll();

        // Produtos mais vendidos
        $topStmt = $pdo->prepare("
            SELECT oi.product_name,
                   SUM(oi.quantity) AS units_sold,
                   SUM(oi.total_price) AS revenue
            FROM order_items oi
            INNER JOIN orders o ON o.id = oi.order_id AND o.store_id = oi.store_id
            WHERE oi.store_id = :s AND o.status != 'cancelled' AND o.created_at BETWEEN :from AND :to
            GROUP BY oi.product_id, oi.product_name
            ORDER BY units_sold DESC, revenue DESC
            LIMIT 8
        ");
        $topStmt->execute(['s' => $storeId, 'from' => $from, 'to' => $to]);
        $topProducts = $topStmt->fetchAll();

        return [
            'total_orders' => (int) ($sales['total_orders'] ?? 0),
            'gross_revenue' => (float) ($sales['gross_revenue'] ?? 0),
            'paid_revenue' => (float) ($sales['paid_revenue'] ?? 0),
            'average_ticket' => (float) ($sales['average_ticket'] ?? 0),
            'cancelled_orders' => (int) ($sales['cancelled_orders'] ?? 0),
            'total_products' => (int) ($products['total_products'] ?? 0),
            'low_stock_count' => (int) ($products['low_stock_count'] ?? 0),
            'out_of_stock_count' => (int) ($products['out_of_stock_count'] ?? 0),
            'customers_count' => $customersCount,
            'daily_series' => $dailySeries,
            'orders_by_status' => $byStatus,
            'top_products' => $topProducts,
        ];
    }

    public function getOrdersForExport(int $storeId, string $fromDate, string $toDate): array
    {
        $stmt = Database::connection()->prepare("
            SELECT order_number, created_at, customer_name, customer_email, status, payment_method, payment_status,
                   subtotal, discount_total, shipping_total, total
            FROM orders
            WHERE store_id = :s AND created_at BETWEEN :from AND :to
            ORDER BY created_at DESC
        ");
        $stmt->execute([
            's' => $storeId,
            'from' => $fromDate . ' 00:00:00',
            'to' => $toDate . ' 23:59:59',
        ]);
        return $stmt->fetchAll();
    }
}

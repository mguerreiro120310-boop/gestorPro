<div class="card mb-4">
  <div class="flex items-center justify-between flex-wrap gap-3">
    <form method="GET" action="/painel/relatorios" class="flex items-center flex-wrap gap-2" data-no-loading>
      <label class="text-sm font-semibold">Período:</label>
      <input type="date" name="de" value="<?= e($fromDate) ?>" class="form-control" style="width:auto;">
      <span class="text-xs text-muted">até</span>
      <input type="date" name="ate" value="<?= e($toDate) ?>" class="form-control" style="width:auto;">
      <button type="submit" class="btn btn-primary btn-sm">Atualizar</button>
    </form>

    <a href="/painel/relatorios/exportar-csv?de=<?= urlencode($fromDate) ?>&ate=<?= urlencode($toDate) ?>" class="btn btn-secondary btn-sm">
      <i data-lucide="download" width="15" height="15"></i> Exportar CSV
    </a>
  </div>
</div>

<div class="kpi-grid">
  <div class="kpi-card"><div><div class="kpi-label">Faturamento bruto</div><div class="kpi-value"><?= money($summary['gross_revenue']) ?></div></div><div class="kpi-icon green"><i data-lucide="trending-up" width="20" height="20"></i></div></div>
  <div class="kpi-card"><div><div class="kpi-label">Pedidos no período</div><div class="kpi-value"><?= (int) $summary['total_orders'] ?></div><div class="kpi-sub">Cancelados: <?= (int) $summary['cancelled_orders'] ?></div></div><div class="kpi-icon"><i data-lucide="shopping-bag" width="20" height="20"></i></div></div>
  <div class="kpi-card"><div><div class="kpi-label">Ticket médio</div><div class="kpi-value"><?= money($summary['average_ticket']) ?></div><div class="kpi-sub">Clientes totais: <?= (int) $summary['customers_count'] ?></div></div><div class="kpi-icon"><i data-lucide="receipt" width="20" height="20"></i></div></div>
</div>

<div class="two-col-equal">
  <div class="card">
    <h3 class="card-title mb-3">Produtos mais vendidos</h3>
    <?php if ($summary['top_products'] === []): ?>
      <p class="text-sm text-muted">Sem vendas no período selecionado.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Produto</th><th>Qtd.</th><th style="text-align:right;">Receita</th></tr></thead>
          <tbody>
            <?php foreach ($summary['top_products'] as $tp): ?>
              <tr>
                <td class="font-semibold"><?= e($tp['product_name']) ?></td>
                <td><?= (int) $tp['units_sold'] ?></td>
                <td style="text-align:right;" class="font-semibold"><?= money($tp['revenue']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3 class="card-title mb-3">Produtos com estoque baixo</h3>
    <?php if ($lowStock === []): ?>
      <p class="text-sm text-success">Nenhum produto abaixo do limite mínimo de estoque.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Produto</th><th>Saldo</th><th>Mínimo</th></tr></thead>
          <tbody>
            <?php foreach ($lowStock as $ls): ?>
              <tr>
                <td><?= e($ls['name']) ?></td>
                <td><span class="badge <?= (int) $ls['stock_quantity'] <= 0 ? 'badge-danger' : 'badge-warning' ?>"><?= (int) $ls['stock_quantity'] ?></span></td>
                <td><?= (int) $ls['low_stock_threshold'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

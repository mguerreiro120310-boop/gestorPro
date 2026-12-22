<?php
$publicPath = store_url($store);
$fullPublicUrl = str_starts_with($publicPath, 'http') ? $publicPath : rtrim((string) config('url'), '/') . $publicPath;
$doneSteps = 0;
foreach ($quickSteps ?? [] as $qs) {
    if (!empty($qs['done'])) {
        $doneSteps++;
    }
}
$totalSteps = max(1, count($quickSteps ?? []));
$progressPct = (int) round(($doneSteps / $totalSteps) * 100);
?>

<div class="ux-share-bar">
  <div class="flex items-center flex-wrap gap-3">
    <span class="badge badge-success"><i data-lucide="radio" width="13" height="13"></i> Loja no ar</span>
    <span class="text-sm font-semibold">Endereço da sua vitrine:</span>
    <span class="ux-share-url"><?= e($fullPublicUrl) ?></span>
  </div>
  <div class="flex items-center flex-wrap gap-2">
    <button type="button" class="btn btn-secondary btn-sm" data-copy-text="<?= e($fullPublicUrl) ?>">
      <i data-lucide="copy" width="14" height="14"></i> Copiar link
    </button>
    <a href="https://wa.me/?text=<?= urlencode('Confira nossa loja virtual ' . $store['name'] . ': ' . $fullPublicUrl) ?>" target="_blank" rel="noopener" class="btn btn-soft btn-sm">
      <i data-lucide="share-2" width="14" height="14"></i> Divulgar no WhatsApp
    </a>
  </div>
</div>

<?php if ($doneSteps < $totalSteps || empty($store['onboarding_completed'])): ?>
  <div class="ux-welcome-card">
    <div class="flex items-center justify-between flex-wrap gap-2">
      <div>
        <h3 class="card-title">Primeiros passos para vender online (<?= $doneSteps ?> de <?= $totalSteps ?> concluídos)</h3>
        <p class="text-xs text-muted" style="margin:2px 0 0;">Siga esta ordem pensada para quem está criando sua primeira loja virtual.</p>
      </div>
      <span class="badge badge-primary"><?= $progressPct ?>% pronto</span>
    </div>
    <div class="ux-progress-track"><div class="ux-progress-fill" style="width:<?= $progressPct ?>%;"></div></div>
    <div class="ux-steps-grid">
      <?php foreach ($quickSteps as $st): ?>
        <div class="ux-step-tile <?= !empty($st['done']) ? 'is-done' : '' ?>">
          <div>
            <div class="flex items-center justify-between mb-2">
              <span style="color:<?= !empty($st['done']) ? 'var(--gp-success)' : 'var(--gp-primary)' ?>;"><i data-lucide="<?= e($st['icon']) ?>" width="19" height="19"></i></span>
              <span class="badge <?= !empty($st['done']) ? 'badge-success' : 'badge-neutral' ?>"><?= !empty($st['done']) ? 'Pronto' : 'Falta' ?></span>
            </div>
            <strong class="text-sm" style="display:block; margin-bottom:3px;"><?= e($st['title']) ?></strong>
            <span class="text-xs text-muted"><?= e($st['desc']) ?></span>
          </div>
          <a href="<?= e($st['url']) ?>" class="btn <?= !empty($st['done']) ? 'btn-secondary' : 'btn-primary' ?> btn-sm btn-block"><?= e($st['cta']) ?></a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<div class="flex items-center justify-between flex-wrap gap-3 mb-4">
  <div>
    <h2 style="margin:0;">Resumo do negócio</h2>
    <p class="text-sm text-muted" style="margin:2px 0 0;">Dados reais da loja <strong><?= e($store['name']) ?></strong> no período selecionado.</p>
  </div>

  <form method="GET" action="/painel" class="flex items-center flex-wrap gap-2" data-no-loading>
    <input type="date" name="from" value="<?= e($fromDate) ?>" class="form-control" style="width:auto; padding:7px 10px;">
    <span class="text-xs text-muted">até</span>
    <input type="date" name="to" value="<?= e($toDate) ?>" class="form-control" style="width:auto; padding:7px 10px;">
    <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
  </form>
</div>

<div class="kpi-grid">
  <div class="kpi-card">
    <div>
      <div class="kpi-label">Total de vendas (período)</div>
      <div class="kpi-value"><?= money($summary['gross_revenue']) ?></div>
      <div class="kpi-sub">Aprovado: <?= money($summary['paid_revenue']) ?></div>
    </div>
    <div class="kpi-icon green"><i data-lucide="dollar-sign" width="20" height="20"></i></div>
  </div>

  <div class="kpi-card">
    <div>
      <div class="kpi-label">Pedidos recebidos</div>
      <div class="kpi-value"><?= (int) $summary['total_orders'] ?></div>
      <div class="kpi-sub"><?= (int) $summary['cancelled_orders'] ?> cancelado(s)</div>
    </div>
    <div class="kpi-icon"><i data-lucide="shopping-bag" width="20" height="20"></i></div>
  </div>

  <div class="kpi-card">
    <div>
      <div class="kpi-label">Ticket médio</div>
      <div class="kpi-value"><?= money($summary['average_ticket']) ?></div>
      <div class="kpi-sub">Pedidos válidos no período</div>
    </div>
    <div class="kpi-icon"><i data-lucide="trending-up" width="20" height="20"></i></div>
  </div>

  <div class="kpi-card">
    <div>
      <div class="kpi-label">Produtos cadastrados</div>
      <div class="kpi-value"><?= (int) $summary['total_products'] ?></div>
      <div class="kpi-sub"><a href="/painel/produtos/novo">+ Novo produto</a></div>
    </div>
    <div class="kpi-icon"><i data-lucide="package" width="20" height="20"></i></div>
  </div>

  <div class="kpi-card">
    <div>
      <div class="kpi-label">Produtos com estoque baixo</div>
      <div class="kpi-value" style="color:<?= $summary['low_stock_count'] > 0 ? 'var(--gp-danger)' : 'var(--gp-navy)' ?>;"><?= (int) $summary['low_stock_count'] ?></div>
      <div class="kpi-sub"><?= (int) $summary['out_of_stock_count'] ?> sem estoque • <a href="/painel/estoque">Repor</a></div>
    </div>
    <div class="kpi-icon <?= $summary['low_stock_count'] > 0 ? 'red' : '' ?>"><i data-lucide="alert-circle" width="20" height="20"></i></div>
  </div>

  <div class="kpi-card">
    <div>
      <div class="kpi-label">Clientes cadastrados</div>
      <div class="kpi-value"><?= (int) $summary['customers_count'] ?></div>
      <div class="kpi-sub"><a href="/painel/clientes">Ver base de clientes</a></div>
    </div>
    <div class="kpi-icon"><i data-lucide="users" width="20" height="20"></i></div>
  </div>
</div>

<div class="charts-grid">
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Evolução do faturamento</h3>
      <span class="badge badge-primary">Por dia</span>
    </div>
    <div class="chart-box"><canvas id="chartRevenue"></canvas></div>
  </div>

  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Pedidos por status</h3>
      <a href="/painel/pedidos" class="text-xs font-semibold">Ver todos</a>
    </div>
    <div class="chart-box"><canvas id="chartStatus"></canvas></div>
  </div>
</div>

<div class="two-col-grid">
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Últimos pedidos</h3>
      <a href="/painel/pedidos" class="btn btn-secondary btn-sm">Gerenciar pedidos</a>
    </div>
    <?php if ($recentOrders === []): ?>
      <div class="empty-state" style="padding:28px 12px;">
        <p class="text-sm">Nenhum pedido recebido ainda. Compartilhe o link da sua loja para começar a vender!</p>
        <a href="<?= e(store_url($store)) ?>" target="_blank" class="btn btn-soft btn-sm">Abrir minha vitrine</a>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead>
            <tr><th>Pedido</th><th>Cliente</th><th>Status</th><th>Total</th></tr>
          </thead>
          <tbody>
            <?php foreach ($recentOrders as $ord): $meta = order_status_meta($ord['status']); ?>
              <tr>
                <td><a href="/painel/pedidos/<?= (int) $ord['id'] ?>" class="font-semibold"><?= e($ord['order_number']) ?></a></td>
                <td><?= e($ord['customer_name']) ?></td>
                <td><span class="badge <?= e($meta['badge']) ?>"><?= e($meta['label']) ?></span></td>
                <td class="font-semibold"><?= money($ord['total']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Produtos mais vendidos</h3>
      <a href="/painel/relatorios" class="text-xs font-semibold">Relatórios</a>
    </div>
    <?php if ($summary['top_products'] === []): ?>
      <div class="empty-state" style="padding:28px 12px;">
        <p class="text-sm">Os produtos mais vendidos aparecerão aqui assim que os primeiros pedidos forem registrados.</p>
      </div>
    <?php else: ?>
      <div class="chart-box" style="height:220px;"><canvas id="chartTopProducts"></canvas></div>
    <?php endif; ?>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (!window.Chart) return;
  const daily = <?= json_encode($summary['daily_series'], JSON_UNESCAPED_UNICODE) ?>;
  const byStatus = <?= json_encode($summary['orders_by_status'], JSON_UNESCAPED_UNICODE) ?>;
  const topProducts = <?= json_encode($summary['top_products'], JSON_UNESCAPED_UNICODE) ?>;

  const statusLabels = {
    awaiting_payment: 'Aguardando pag.',
    payment_approved: 'Aprovado',
    preparing: 'Em preparação',
    shipped: 'Enviado',
    delivered: 'Entregue',
    cancelled: 'Cancelado'
  };

  new Chart(document.getElementById('chartRevenue'), {
    type: 'line',
    data: {
      labels: daily.length ? daily.map(d => d.day.split('-').reverse().slice(0,2).join('/')) : ['Sem dados'],
      datasets: [{
        label: 'Faturamento (R$)',
        data: daily.length ? daily.map(d => Number(d.revenue)) : [0],
        borderColor: '#2563EB',
        backgroundColor: 'rgba(37, 99, 235, 0.12)',
        fill: true,
        tension: 0.35,
        borderWidth: 2.5
      }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
  });

  new Chart(document.getElementById('chartStatus'), {
    type: 'doughnut',
    data: {
      labels: byStatus.length ? byStatus.map(s => statusLabels[s.status] || s.status) : ['Sem pedidos'],
      datasets: [{
        data: byStatus.length ? byStatus.map(s => Number(s.qty)) : [1],
        backgroundColor: byStatus.length ? ['#2563EB', '#16A36A', '#0284C7', '#6366F1', '#D97706', '#DC2626'] : ['#E2E8F0']
      }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
  });

  const topCanvas = document.getElementById('chartTopProducts');
  if (topCanvas && topProducts.length) {
    new Chart(topCanvas, {
      type: 'bar',
      data: {
        labels: topProducts.map(p => p.product_name.slice(0, 22)),
        datasets: [{
          label: 'Unidades vendidas',
          data: topProducts.map(p => Number(p.units_sold)),
          backgroundColor: '#2563EB',
          borderRadius: 6
        }]
      },
      options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
  }
});
</script>

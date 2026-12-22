<div class="card mb-4">
  <form method="GET" action="/painel/pedidos" class="flex items-center flex-wrap gap-3" data-no-loading>
    <input type="text" name="q" value="<?= e($filters['search']) ?>" class="form-control" placeholder="Buscar nº do pedido, cliente ou e-mail..." style="flex:1; min-width:220px;">
    <select name="status" class="form-select" style="width:auto;">
      <option value="">Todos os status</option>
      <?php foreach (\App\Services\OrderService::VALID_STATUSES as $st): ?>
        <option value="<?= e($st) ?>" <?= $filters['status'] === $st ? 'selected' : '' ?>><?= e(order_status_meta($st)['label']) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="date" name="de" value="<?= e($filters['date_from']) ?>" class="form-control" style="width:auto;">
    <input type="date" name="ate" value="<?= e($filters['date_to']) ?>" class="form-control" style="width:auto;">
    <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
  </form>
</div>

<div class="card" style="padding:0; overflow:hidden;">
  <?php if ($orders === []): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="shopping-bag" width="26" height="26"></i></div>
      <h3>Nenhum pedido encontrado</h3>
      <p class="text-sm">Os pedidos realizados na sua loja virtual aparecerão aqui em tempo real.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Pedido</th><th>Data</th><th>Cliente</th><th>Itens</th><th>Pagamento</th><th>Status</th><th>Total</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($orders as $o): $meta = order_status_meta((string) $o['status']); ?>
            <tr>
              <td><a href="/painel/pedidos/<?= (int) $o['id'] ?>" class="font-bold"><?= e($o['order_number']) ?></a></td>
              <td class="text-xs text-muted"><?= format_date_br((string) $o['created_at']) ?></td>
              <td>
                <div class="font-semibold"><?= e($o['customer_name']) ?></div>
                <div class="text-xs text-muted"><?= e($o['customer_email']) ?></div>
              </td>
              <td><?= (int) $o['items_count'] ?></td>
              <td class="text-xs"><?= strtoupper(e((string) $o['payment_method'])) ?></td>
              <td><span class="badge <?= e($meta['badge']) ?>"><?= e($meta['label']) ?></span></td>
              <td class="font-bold"><?= money($o['total']) ?></td>
              <td style="text-align:right;"><a href="/painel/pedidos/<?= (int) $o['id'] ?>" class="btn btn-soft btn-sm">Detalhes</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

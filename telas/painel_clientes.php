<div class="card mb-4">
  <form method="GET" action="/painel/clientes" class="flex items-center gap-3" data-no-loading>
    <input type="text" name="q" value="<?= e($search) ?>" class="form-control" placeholder="Buscar cliente por nome, e-mail ou telefone..." style="max-width:420px;">
    <button type="submit" class="btn btn-primary btn-sm">Buscar</button>
  </form>
</div>

<div class="card" style="padding:0; overflow:hidden;">
  <?php if ($customers === []): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="users" width="26" height="26"></i></div>
      <h3>Nenhum cliente registrado</h3>
      <p class="text-sm">Os clientes são cadastrados automaticamente quando realizam pedidos em sua loja virtual.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Cliente</th><th>Telefone</th><th>Pedidos</th><th>Total gasto</th><th>Último pedido</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($customers as $c): ?>
            <tr>
              <td>
                <div class="font-semibold"><?= e($c['name']) ?></div>
                <div class="text-xs text-muted"><?= e($c['email']) ?></div>
              </td>
              <td class="text-sm"><?= e($c['phone'] ?: '—') ?></td>
              <td><?= (int) $c['orders_count'] ?></td>
              <td class="font-semibold"><?= money($c['total_spent']) ?></td>
              <td class="text-xs text-muted"><?= format_date_br($c['last_order_at']) ?></td>
              <td style="text-align:right;"><a href="/painel/clientes/<?= (int) $c['id'] ?>" class="btn btn-soft btn-sm">Ver ficha</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

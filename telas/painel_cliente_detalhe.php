<div class="mb-4">
  <a href="/painel/clientes" class="text-sm">&larr; Voltar para clientes</a>
  <h2 class="mt-2"><?= e($customer['name']) ?></h2>
  <p class="text-sm text-muted"><?= e($customer['email']) ?> • <?= e($customer['phone'] ?: 'Sem telefone') ?></p>
</div>

<div class="two-col-grid">
  <div class="card">
    <h3 class="card-title mb-3">Pedidos do cliente (<?= count($customer['orders']) ?>)</h3>
    <?php if ($customer['orders'] === []): ?>
      <p class="text-sm text-muted">Nenhum pedido registrado.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Pedido</th><th>Data</th><th>Status</th><th>Total</th></tr></thead>
          <tbody>
            <?php foreach ($customer['orders'] as $o): $m = order_status_meta((string) $o['status']); ?>
              <tr>
                <td><a href="/painel/pedidos/<?= (int) $o['id'] ?>" class="font-semibold"><?= e($o['order_number']) ?></a></td>
                <td class="text-xs text-muted"><?= format_date_br((string) $o['created_at']) ?></td>
                <td><span class="badge <?= e($m['badge']) ?>"><?= e($m['label']) ?></span></td>
                <td class="font-semibold"><?= money($o['total']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3 class="card-title mb-3">Endereços cadastrados</h3>
    <?php if ($customer['addresses'] === []): ?>
      <p class="text-sm text-muted">Nenhum endereço cadastrado.</p>
    <?php else: ?>
      <?php foreach ($customer['addresses'] as $a): ?>
        <div style="padding:12px; border:1px solid var(--gp-border); border-radius:8px; margin-bottom:10px;" class="text-sm">
          <strong><?= e($a['street']) ?>, <?= e($a['number']) ?></strong> <?= e($a['complement'] ?? '') ?><br>
          <?= e($a['neighborhood'] ?? '') ?> — <?= e($a['city']) ?>/<?= e($a['state']) ?><br>
          <span class="text-xs text-muted">CEP: <?= e($a['zip_code']) ?></span>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

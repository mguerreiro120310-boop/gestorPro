<?php $meta = order_status_meta((string) $order['status']); $addr = $order['shipping_address'] ?? []; ?>
<div class="flex items-center justify-between flex-wrap gap-3 mb-4">
  <div>
    <a href="/painel/pedidos" class="text-sm">&larr; Voltar aos pedidos</a>
    <h2 style="margin:4px 0 0;">Pedido <?= e($order['order_number']) ?> <span class="badge <?= e($meta['badge']) ?>" style="vertical-align:middle;"><?= e($meta['label']) ?></span></h2>
    <p class="text-xs text-muted">Criado em <?= format_date_br((string) $order['created_at']) ?></p>
  </div>
</div>

<div class="two-col-grid">
  <div style="display:grid; gap:18px;">
    <div class="card">
      <h3 class="card-title mb-3">Itens do pedido</h3>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Produto</th><th>Qtd.</th><th>Unitário</th><th style="text-align:right;">Subtotal</th></tr></thead>
          <tbody>
            <?php foreach ($order['items'] as $it): ?>
              <tr>
                <td>
                  <strong><?= e($it['product_name']) ?></strong>
                  <?php if (!empty($it['sku'])): ?><div class="text-xs text-muted">SKU: <?= e($it['sku']) ?></div><?php endif; ?>
                </td>
                <td><?= (int) $it['quantity'] ?></td>
                <td><?= money($it['unit_price']) ?></td>
                <td style="text-align:right;" class="font-semibold"><?= money($it['total_price']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div style="margin-top:16px; border-top:1px solid var(--gp-border); padding-top:12px; display:grid; gap:6px; max-width:300px; margin-left:auto;">
        <div class="flex justify-between text-sm"><span class="text-muted">Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
        <?php if ((float) $order['discount_total'] > 0): ?>
          <div class="flex justify-between text-sm text-success"><span>Desconto (<?= e($order['coupon_code']) ?>)</span><span>- <?= money($order['discount_total']) ?></span></div>
        <?php endif; ?>
        <div class="flex justify-between text-sm"><span class="text-muted">Frete (<?= e($order['shipping_method_name']) ?>)</span><span><?= money($order['shipping_total']) ?></span></div>
        <div class="flex justify-between font-bold" style="font-size:1.1rem; border-top:1px solid var(--gp-border); padding-top:8px;"><span>Total</span><span><?= money($order['total']) ?></span></div>
      </div>
    </div>

    <div class="card">
      <h3 class="card-title mb-3">Histórico do pedido</h3>
      <div style="display:grid; gap:10px;">
        <?php foreach ($order['history'] as $h): $hm = order_status_meta((string) $h['to_status']); ?>
          <div style="padding:10px 12px; border-left:3px solid var(--gp-primary); background:var(--gp-bg); border-radius:0 8px 8px 0;">
            <div class="flex items-center justify-between gap-2">
              <span class="badge <?= e($hm['badge']) ?>"><?= e($hm['label']) ?></span>
              <span class="text-xs text-muted"><?= format_date_br((string) $h['created_at']) ?></span>
            </div>
            <p class="text-sm mt-2" style="margin-bottom:2px;"><?= e($h['comment']) ?></p>
            <?php if (!empty($h['user_name'])): ?><span class="text-xs text-muted">Por: <?= e($h['user_name']) ?></span><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div style="display:grid; gap:18px;">
    <div class="card">
      <h3 class="card-title mb-3">Atualizar andamento</h3>
      <form method="POST" action="/painel/pedidos/<?= (int) $order['id'] ?>/status">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Novo status</label>
          <select name="status" class="form-select">
            <?php foreach (\App\Services\OrderService::VALID_STATUSES as $st): ?>
              <option value="<?= e($st) ?>" <?= $order['status'] === $st ? 'selected' : '' ?>><?= e(order_status_meta($st)['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Observação (ex.: código de rastreio)</label>
          <input type="text" name="comment" class="form-control" placeholder="Opcional">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Atualizar pedido</button>
        <p class="form-hint">Ao marcar como "Cancelado", o estoque dos produtos é estornado automaticamente.</p>
      </form>
    </div>

    <div class="card">
      <h3 class="card-title mb-2">Cliente & Entrega</h3>
      <p class="text-sm"><strong><?= e($order['customer_name']) ?></strong><br><?= e($order['customer_email']) ?><br><?= e($order['customer_phone'] ?: '—') ?></p>
      <p class="text-sm text-muted">
        <strong>Forma de entrega:</strong> <?= e($order['shipping_method_name']) ?><br>
        <?php if (!empty($addr['street'])): ?>
          <?= e($addr['street']) ?>, <?= e($addr['number'] ?? 'S/N') ?> <?= e($addr['complement'] ?? '') ?><br>
          <?= e($addr['neighborhood'] ?? '') ?> — <?= e($addr['city'] ?? '') ?>/<?= e($addr['state'] ?? '') ?> • CEP <?= e($addr['zip_code'] ?? '') ?>
        <?php else: ?>
          Retirada na loja.
        <?php endif; ?>
      </p>
      <p class="text-sm" style="margin-bottom:0;">
        <strong>Pagamento:</strong> <?= strtoupper(e((string) $order['payment_method'])) ?>
        <span class="badge badge-neutral"><?= e($order['payment_status']) ?></span>
      </p>
    </div>
  </div>
</div>

<div class="ux-guide-banner mb-4">
  <div class="ux-guide-icon"><i data-lucide="boxes" width="20" height="20"></i></div>
  <div class="text-sm">
    <strong>Controle simples e seguro:</strong> Use <strong>Entrada</strong> quando chegar mercadoria nova, <strong>Saída</strong> para retiradas/avarias e <strong>Ajuste</strong> para corrigir a contagem total da prateleira.
  </div>
</div>

<div class="two-col-grid mb-4">
  <div class="card">
    <h3 class="card-title mb-3">Registrar movimentação de estoque</h3>
    <form method="POST" action="/painel/estoque/movimentar">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Qual produto? *</label>
        <select name="product_id" data-inv-product class="form-select" required>
          <option value="">Selecione um produto...</option>
          <?php foreach ($allProducts as $p): ?>
            <option value="<?= (int) $p['id'] ?>" data-stock="<?= (int) $p['stock_quantity'] ?>" <?= $productFilter === (int) $p['id'] ? 'selected' : '' ?>>
              <?= e($p['name']) ?> (Saldo atual: <?= (int) $p['stock_quantity'] ?> un.)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">O que aconteceu? *</label>
          <select name="type" data-inv-type class="form-select" required>
            <option value="in">Entrada (+ somar novas unidades)</option>
            <option value="out">Saída (- retirar unidades)</option>
            <option value="adjustment">Ajuste manual (= definir saldo exato)</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Quantidade *</label>
          <input type="number" min="0" max="999999" name="quantity" data-inv-qty class="form-control" value="1" required>
        </div>
      </div>
      <p class="text-xs font-semibold mb-3" id="inventoryBalancePreview">Selecione um produto acima para visualizar o cálculo do saldo.</p>

      <div class="form-group">
        <label class="form-label">Motivo (para seu histórico) *</label>
        <input type="text" name="reason" class="form-control" minlength="3" maxlength="200" data-counter placeholder="Ex.: Chegada de fornecedor NF 1240, contagem física..." required>
      </div>
      <button type="submit" class="btn btn-primary">Confirmar e atualizar estoque</button>
    </form>
  </div>

  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Produtos precisando de reposição</h3>
      <span class="badge <?= count($lowStock) > 0 ? 'badge-danger' : 'badge-success' ?>"><?= count($lowStock) ?> alerta(s)</span>
    </div>
    <?php if ($lowStock === []): ?>
      <div class="alert alert-success" style="margin:0;">Tudo em dia! Todos os seus produtos estão acima do estoque mínimo.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Produto</th><th>Saldo atual</th><th>Alerta mínimo</th></tr></thead>
          <tbody>
            <?php foreach ($lowStock as $ls): ?>
              <tr>
                <td><a href="/painel/estoque?produto=<?= (int) $ls['id'] ?>" class="font-semibold"><?= e($ls['name']) ?></a></td>
                <td><span class="badge <?= (int) $ls['stock_quantity'] <= 0 ? 'badge-danger' : 'badge-warning' ?>"><?= (int) $ls['stock_quantity'] ?> un.</span></td>
                <td class="text-muted"><?= (int) $ls['low_stock_threshold'] ?> un.</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="card" style="padding:0; overflow:hidden;">
  <div style="padding:18px 20px; border-bottom:1px solid var(--gp-border);" class="flex items-center justify-between flex-wrap gap-2">
    <h3 class="card-title" style="margin:0;">Histórico de movimentações</h3>
    <span class="text-xs text-muted">Últimos <?= count($movements) ?> registros auditáveis</span>
  </div>
  <?php if ($movements === []): ?>
    <div class="empty-state"><p class="text-sm">Nenhuma movimentação registrada ainda.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Data</th><th>Produto</th><th>Tipo</th><th>Variação</th><th>Saldo</th><th>Motivo</th><th>Responsável</th></tr>
        </thead>
        <tbody>
          <?php foreach ($movements as $m): ?>
            <?php
              $typeLabel = match ($m['type']) {
                'in' => ['Entrada', 'badge-success'],
                'out' => ['Saída', 'badge-danger'],
                'adjustment' => ['Ajuste', 'badge-info'],
                'order_sale' => ['Venda', 'badge-primary'],
                'order_cancel' => ['Estorno', 'badge-warning'],
                default => [$m['type'], 'badge-neutral'],
              };
            ?>
            <tr>
              <td class="text-xs text-muted"><?= format_date_br((string) $m['created_at']) ?></td>
              <td class="font-semibold"><?= e($m['product_name']) ?></td>
              <td><span class="badge <?= $typeLabel[1] ?>"><?= $typeLabel[0] ?></span></td>
              <td class="font-semibold <?= (int) $m['quantity_change'] >= 0 ? 'text-success' : 'text-danger' ?>">
                <?= (int) $m['quantity_change'] >= 0 ? '+' : '' ?><?= (int) $m['quantity_change'] ?>
              </td>
              <td class="text-xs"><?= (int) $m['previous_quantity'] ?> &rarr; <strong><?= (int) $m['new_quantity'] ?></strong></td>
              <td class="text-sm"><?= e($m['reason']) ?></td>
              <td class="text-xs text-muted"><?= e($m['user_name'] ?: ($m['order_number'] ? 'Pedido ' . $m['order_number'] : 'Sistema')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

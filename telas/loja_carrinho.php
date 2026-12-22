<section class="sf-section">
  <div class="sf-stepper">
    <span class="sf-step-pill active">1. Carrinho</span>
    <span class="text-muted">&rarr;</span>
    <span class="sf-step-pill">2. Entrega e Pagamento</span>
    <span class="text-muted">&rarr;</span>
    <span class="sf-step-pill">3. Confirmação</span>
  </div>

  <h1 style="font-size:1.7rem; margin-bottom:18px;">Seu carrinho de compras</h1>

  <?php if ($cartSummary['items'] === []): ?>
    <div class="card empty-state">
      <div class="empty-state-icon"><i data-lucide="shopping-cart" width="28" height="28"></i></div>
      <h3>Seu carrinho está vazio</h3>
      <p class="text-sm">Explore os produtos da loja e adicione seus favoritos ao carrinho.</p>
      <a href="<?= e(store_url($store, 'catalogo')) ?>" class="btn btn-primary mt-2">Continuar comprando</a>
    </div>
  <?php else: ?>
    <div class="sf-checkout-grid">
      <div class="card" style="padding:0; overflow:hidden;">
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Produto</th><th>Preço</th><th>Qtd.</th><th>Subtotal</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($cartSummary['items'] as $it): ?>
                <tr>
                  <td>
                    <div class="flex items-center gap-3">
                      <?php if (!empty($it['image'])): ?>
                        <img src="<?= e($it['image']) ?>" alt="" class="thumb-sm">
                      <?php else: ?>
                        <span class="thumb-placeholder"><i data-lucide="package" width="18" height="18"></i></span>
                      <?php endif; ?>
                      <div>
                        <a href="<?= e(store_url($store, 'produto/' . $it['slug'])) ?>" class="font-semibold" style="color:var(--gp-navy);"><?= e($it['name']) ?></a>
                        <div class="text-xs text-muted">Disponível: <?= (int) $it['stock_quantity'] ?> un.</div>
                      </div>
                    </div>
                  </td>
                  <td><?= money($it['effective_price']) ?></td>
                  <td>
                    <form method="POST" action="<?= e(store_url($store, 'carrinho/atualizar')) ?>" class="flex items-center gap-2" data-no-loading>
                      <?= csrf_field() ?>
                      <input type="hidden" name="product_id" value="<?= (int) $it['product_id'] ?>">
                      <input type="number" name="quantity" min="1" max="<?= (int) $it['stock_quantity'] ?>" value="<?= (int) $it['quantity'] ?>" class="form-control" style="width:72px; padding:6px 8px;">
                      <button type="submit" class="btn btn-secondary btn-sm">OK</button>
                    </form>
                  </td>
                  <td class="font-bold"><?= money($it['line_total']) ?></td>
                  <td>
                    <form method="POST" action="<?= e(store_url($store, 'carrinho/remover')) ?>" data-no-loading>
                      <?= csrf_field() ?>
                      <input type="hidden" name="product_id" value="<?= (int) $it['product_id'] ?>">
                      <button type="submit" class="btn btn-danger-outline btn-sm" title="Remover"><i data-lucide="trash-2" width="14" height="14"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div style="padding:14px 18px; border-top:1px solid var(--gp-border);">
          <a href="<?= e(store_url($store, 'catalogo')) ?>" class="btn btn-secondary btn-sm">&larr; Continuar comprando</a>
        </div>
      </div>

      <div style="display:grid; gap:16px;">
        <div class="card">
          <h3 class="card-title mb-3">Cupom de desconto</h3>
          <?php if ($cartSummary['coupon']): ?>
            <div class="flex items-center justify-between alert alert-success" style="margin:0;">
              <span>Cupom <strong><?= e($cartSummary['coupon']['code']) ?></strong> aplicado!</span>
              <form method="POST" action="<?= e(store_url($store, 'carrinho/cupom/remover')) ?>" data-no-loading>
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-secondary btn-sm">Remover</button>
              </form>
            </div>
          <?php else: ?>
            <form method="POST" action="<?= e(store_url($store, 'carrinho/cupom')) ?>" class="flex gap-2">
              <?= csrf_field() ?>
              <input type="text" name="code" class="form-control" minlength="3" maxlength="25" data-mask="code" placeholder="Digite o código" required>
              <button type="submit" class="btn btn-secondary">Aplicar</button>
            </form>
          <?php endif; ?>
        </div>

        <div class="card">
          <h3 class="card-title mb-3">Resumo do pedido</h3>
          <div style="display:grid; gap:8px; margin-bottom:18px;">
            <div class="flex justify-between text-sm"><span class="text-muted">Subtotal (<?= (int) $cartSummary['total_items'] ?> itens)</span><span><?= money($cartSummary['subtotal']) ?></span></div>
            <?php if ($cartSummary['discount'] > 0): ?>
              <div class="flex justify-between text-sm text-success"><span>Desconto</span><span>- <?= money($cartSummary['discount']) ?></span></div>
            <?php endif; ?>
            <div class="flex justify-between font-bold" style="font-size:1.15rem; border-top:1px solid var(--gp-border); padding-top:10px;">
              <span>Total estimado</span>
              <span><?= money($cartSummary['total_without_shipping']) ?></span>
            </div>
            <span class="text-xs text-muted">O valor do frete será calculado na etapa de entrega.</span>
          </div>
          <a href="<?= e(store_url($store, 'checkout')) ?>" class="btn btn-primary btn-lg btn-block">Ir para o checkout &rarr;</a>
        </div>
      </div>
    </div>
  <?php endif; ?>
</section>

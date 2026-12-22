<?php
$initialShipCost = isset($shippingMethods[0]['calculated_cost']) ? (float) $shippingMethods[0]['calculated_cost'] : 0.0;
$initialGrandTotal = max(0.0, (float) $cartSummary['total_without_shipping'] + $initialShipCost);
$loggedCustomer = store_customer((int) $store['id']) ?? [];
?>
<section class="sf-section" data-checkout-subtotal="<?= e((string) $cartSummary['total_without_shipping']) ?>">
  <div class="sf-stepper">
    <a href="<?= e(store_url($store, 'carrinho')) ?>" class="sf-step-pill done">&#10003; 1. Carrinho</a>
    <span class="text-muted">&rarr;</span>
    <span class="sf-step-pill active">2. Entrega e Pagamento</span>
    <span class="text-muted">&rarr;</span>
    <span class="sf-step-pill">3. Confirmação</span>
  </div>

  <h1 style="font-size:1.7rem; margin-bottom:6px;">Finalizar pedido</h1>
  <p class="text-sm text-muted mb-4">Confira seus dados de contato, entrega e pagamento para concluir a compra.</p>

  <form method="POST" action="<?= e(store_url($store, 'checkout')) ?>">
    <?= csrf_field() ?>
    <div class="sf-checkout-grid">
      <div style="display:grid; gap:18px;">
        <div class="card">
          <h3 class="card-title mb-3">1. Seus dados para contato</h3>
          <div class="form-group">
            <label class="form-label">Nome completo *</label>
            <input type="text" name="customer_name" class="form-control" minlength="3" maxlength="120" data-counter value="<?= e($loggedCustomer['name'] ?? '') ?>" placeholder="Como devemos chamar você?" autocomplete="name" required>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">E-mail (para receber o comprovante) *</label>
              <input type="email" name="customer_email" class="form-control" maxlength="150" value="<?= e($loggedCustomer['email'] ?? '') ?>" placeholder="voce@exemplo.com.br" autocomplete="email" required>
            </div>
            <div class="form-group">
              <label class="form-label">Celular / WhatsApp *</label>
              <input type="tel" name="customer_phone" class="form-control" inputmode="numeric" maxlength="15" data-mask="phone" value="<?= e($loggedCustomer['phone'] ?? '') ?>" placeholder="(11) 99999-0000" autocomplete="tel" required>
            </div>
          </div>
        </div>

        <div class="card">
          <h3 class="card-title mb-3">2. Como deseja receber seu pedido?</h3>
          <div style="display:grid; gap:10px;">
            <?php foreach ($shippingMethods as $idx => $sm): ?>
              <label class="ux-choice-card">
                <span class="flex items-center gap-3">
                  <input
                    type="radio"
                    name="shipping_method_id"
                    value="<?= (int) $sm['id'] ?>"
                    data-shipping-cost="<?= e((string) $sm['calculated_cost']) ?>"
                    data-shipping-type="<?= e((string) $sm['type']) ?>"
                    <?= $idx === 0 ? 'checked' : '' ?>
                    required
                  >
                  <span>
                    <strong><?= e($sm['name']) ?></strong>
                    <?php if (!empty($sm['estimated_days'])): ?><div class="text-xs text-muted">Prazo estimado: <?= e($sm['estimated_days']) ?></div><?php endif; ?>
                  </span>
                </span>
                <strong class="<?= (float) $sm['calculated_cost'] <= 0 ? 'text-success' : '' ?>">
                  <?= (float) $sm['calculated_cost'] <= 0 ? 'Grátis' : money($sm['calculated_cost']) ?>
                </strong>
              </label>
            <?php endforeach; ?>
          </div>

          <div id="checkoutAddressSection" style="margin-top:20px; border-top:1px solid var(--gp-border); padding-top:16px;">
            <h4 class="mb-2">Endereço de entrega</h4>
            <p class="text-xs text-muted mb-3">Digite seu CEP para preenchermos a rua, bairro e cidade automaticamente.</p>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">CEP *</label>
                <input type="text" name="zip_code" class="form-control" inputmode="numeric" maxlength="9" data-mask="cep" data-delivery-required placeholder="00000-000" autocomplete="postal-code">
                <span class="form-hint" id="cepLookupStatus"></span>
              </div>
              <div class="form-group">
                <label class="form-label">Bairro</label>
                <input type="text" name="neighborhood" class="form-control" maxlength="80" placeholder="Seu bairro">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Rua / Avenida *</label>
                <input type="text" name="street" class="form-control" maxlength="140" data-delivery-required autocomplete="address-line1">
              </div>
              <div class="form-group">
                <label class="form-label">Número *</label>
                <input type="text" name="number" class="form-control" maxlength="15" data-delivery-required placeholder="Ex.: 120 ou S/N">
              </div>
            </div>
            <div class="form-row-3">
              <div class="form-group">
                <label class="form-label">Complemento</label>
                <input type="text" name="complement" class="form-control" maxlength="80" placeholder="Apto, bloco...">
              </div>
              <div class="form-group">
                <label class="form-label">Cidade *</label>
                <input type="text" name="city" class="form-control" maxlength="80" data-delivery-required>
              </div>
              <div class="form-group">
                <label class="form-label">Estado (UF) *</label>
                <input type="text" name="state" class="form-control" maxlength="2" data-mask="uf" data-delivery-required placeholder="SP">
              </div>
            </div>
          </div>
        </div>

        <div class="card">
          <h3 class="card-title mb-3">3. Escolha a forma de pagamento</h3>
          <div style="display:grid; gap:10px;">
            <?php if (!empty($store['enable_pix'])): ?>
              <label class="ux-choice-card">
                <span class="flex items-center gap-3">
                  <input type="radio" name="payment_method" value="pix" checked>
                  <span><strong>Pix</strong> — QR Code e código Copia e Cola na próxima tela</span>
                </span>
                <span class="badge badge-success">Mais rápido</span>
              </label>
            <?php endif; ?>
            <?php if (!empty($store['enable_credit_card'])): ?>
              <label class="ux-choice-card">
                <span class="flex items-center gap-3">
                  <input type="radio" name="payment_method" value="credit_card" <?= empty($store['enable_pix']) ? 'checked' : '' ?>>
                  <span><strong>Cartão de crédito</strong> — Ambiente seguro do provedor</span>
                </span>
              </label>
            <?php endif; ?>
            <?php if (!empty($store['enable_boleto'])): ?>
              <label class="ux-choice-card">
                <span class="flex items-center gap-3">
                  <input type="radio" name="payment_method" value="boleto">
                  <span><strong>Boleto bancário</strong> — Compensação em 1 a 2 dias úteis</span>
                </span>
              </label>
            <?php endif; ?>
          </div>
          <div class="form-group mt-3" style="margin-bottom:0;">
            <label class="form-label">Observações para a loja (opcional)</label>
            <input type="text" name="notes" class="form-control" maxlength="300" data-counter placeholder="Ex.: Entregar na portaria, embrulhar para presente...">
          </div>
        </div>
      </div>

      <div class="card" style="position:sticky; top:96px;">
        <h3 class="card-title mb-3">Resumo da sua compra</h3>
        <div style="display:grid; gap:10px; margin-bottom:14px;">
          <?php foreach ($cartSummary['items'] as $it): ?>
            <div class="flex justify-between text-sm">
              <span><?= (int) $it['quantity'] ?>x <?= e($it['name']) ?></span>
              <strong><?= money($it['line_total']) ?></strong>
            </div>
          <?php endforeach; ?>
        </div>
        <div style="border-top:1px solid var(--gp-border); padding-top:12px; display:grid; gap:7px; margin-bottom:18px;">
          <div class="flex justify-between text-sm"><span class="text-muted">Produtos</span><span><?= money($cartSummary['subtotal']) ?></span></div>
          <?php if ($cartSummary['discount'] > 0): ?>
            <div class="flex justify-between text-sm text-success"><span>Desconto (<?= e($cartSummary['coupon']['code']) ?>)</span><span>- <?= money($cartSummary['discount']) ?></span></div>
          <?php endif; ?>
          <div class="flex justify-between text-sm">
            <span class="text-muted">Entrega</span>
            <span id="checkoutShippingValue" class="font-semibold <?= $initialShipCost <= 0 ? 'text-success' : '' ?>">
              <?= $initialShipCost <= 0 ? 'Grátis' : money($initialShipCost) ?>
            </span>
          </div>
          <div class="flex justify-between font-bold" style="font-size:1.2rem; border-top:1px solid var(--gp-border); padding-top:10px;">
            <span>Total a pagar</span>
            <span id="checkoutGrandTotal" style="color:var(--store-primary);"><?= money($initialGrandTotal) ?></span>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block">
          <i data-lucide="lock" width="17" height="17"></i> Confirmar pedido agora
        </button>
        <p class="text-xs text-muted mt-3" style="text-align:center; margin-bottom:0;">
          Compra protegida. Dados de cartão nunca são salvos nesta loja.
        </p>
      </div>
    </div>
  </form>
</section>

<?php
$meta = order_status_meta((string) $order['status']);
$payment = $order['payments'][0] ?? null;
$secureOrderPath = store_url($store, 'pedido/' . $order['order_number']) . '?token=' . urlencode((string) ($order['public_token'] ?? ''));
?>
<section class="sf-section" style="max-width:780px; margin:24px auto 40px;">
  <div class="sf-stepper" style="justify-content:center;">
    <span class="sf-step-pill done">&#10003; 1. Carrinho</span>
    <span class="text-muted">&rarr;</span>
    <span class="sf-step-pill done">&#10003; 2. Entrega e Pagamento</span>
    <span class="text-muted">&rarr;</span>
    <span class="sf-step-pill active">&#10003; 3. Confirmação</span>
  </div>

  <div class="card" style="padding:32px;">
    <div style="text-align:center; margin-bottom:24px;">
      <div class="empty-state-icon" style="background:var(--gp-success-bg); color:var(--gp-success);">
        <i data-lucide="check-circle-2" width="30" height="30"></i>
      </div>
      <h1>Pedido registrado com sucesso!</h1>
      <p class="text-muted">Número do pedido: <strong><?= e($order['order_number']) ?></strong> • <span class="badge <?= e($meta['badge']) ?>"><?= e($meta['label']) ?></span></p>
      <button type="button" class="btn btn-soft btn-sm mt-2" data-copy-text="<?= e($secureOrderPath) ?>">
        <i data-lucide="link" width="14" height="14"></i> Copiar link privado para acompanhar este pedido
      </button>
    </div>

    <?php
      $payMethod = (string) ($order['payment_method'] ?? 'pix');
      $pixCode = (string) ($payment['qr_code'] ?? '');
      $pixKeyDisplay = trim((string) ($store['pix_key'] ?: ($store['contact_email'] ?? '')));
      if ($pixCode === '' && $pixKeyDisplay !== '') {
          $pixCode = \App\Services\PixPayloadService::generate(
              $pixKeyDisplay,
              (string) ($store['pix_beneficiary_name'] ?: $store['name']),
              (string) ($store['pix_city'] ?: 'SAO PAULO'),
              (float) $order['total'],
              (string) $order['order_number']
          );
      }
      $qrImgSrc = !empty($payment['qr_code_base64'])
          ? 'data:image/png;base64,' . $payment['qr_code_base64']
          : ($pixCode !== '' ? 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=8&data=' . urlencode($pixCode) : '');

      // Linha digitável ilustrativa para ambiente de teste quando Boleto não está conectado ao Mercado Pago
      $boletoSeed = preg_replace('/\D/', '', hash('sha256', (string) $order['order_number']));
      $boletoDigits = str_pad(substr((string) $boletoSeed, 0, 33), 33, '0');
      $boletoAmountCents = str_pad((string) (int) round(((float) $order['total']) * 100), 10, '0', STR_PAD_LEFT);
      $boletoLine = sprintf(
          '23790.%s %s.%s %s.%s 1 %s%s',
          substr($boletoDigits, 0, 5),
          substr($boletoDigits, 5, 5),
          substr($boletoDigits, 10, 6),
          substr($boletoDigits, 16, 5),
          substr($boletoDigits, 21, 6),
          substr($boletoDigits, 27, 4),
          $boletoAmountCents
      );
      $boletoDueDate = date('d/m/Y', strtotime('+3 days'));
    ?>

    <?php if ($payment && !empty($payment['payment_url'])): ?>
      <div class="alert alert-info" style="justify-content:space-between; align-items:center; flex-wrap:wrap;">
        <span>Finalize seu pagamento com segurança no ambiente do provedor:</span>
        <a href="<?= e($payment['payment_url']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Pagar agora</a>
      </div>
    <?php elseif ($payMethod === 'boleto'): ?>
      <div class="alert alert-info" style="flex-direction:column; align-items:stretch; gap:10px;">
        <div>
          <strong style="font-size:1.05rem;">Boleto Bancário — <?= money($order['total']) ?></strong>
          <div class="text-xs text-muted mt-1">Vencimento: <strong><?= e($boletoDueDate) ?></strong> • <span class="badge badge-warning">Modo de teste</span></div>
        </div>
        <div>
          <div class="text-xs font-semibold mb-1">Linha digitável do boleto:</div>
          <div class="code-box"><?= e($boletoLine) ?></div>
        </div>
        <div class="flex flex-wrap gap-2">
          <button type="button" class="btn btn-primary btn-sm" data-copy-text="<?= e($boletoLine) ?>">
            <i data-lucide="copy" width="14" height="14"></i> Copiar código de barras
          </button>
          <?php if (!empty($store['whatsapp'])): ?>
            <a href="https://wa.me/<?= e($store['whatsapp']) ?>?text=<?= urlencode('Olá! Fiz o pedido ' . $order['order_number'] . ' via Boleto (' . money($order['total']) . ').') ?>" target="_blank" rel="noopener" class="btn btn-success btn-sm">
              <i data-lucide="message-circle" width="14" height="14"></i> Falar com a loja no WhatsApp
            </a>
          <?php endif; ?>
        </div>
        <p class="text-xs text-muted" style="margin:0;">Para emitir boletos bancários registrados automaticamente, conecte sua conta do Mercado Pago em <em>Painel → Configurações → Pagamentos</em>.</p>
      </div>
    <?php elseif ($payMethod === 'credit_card'): ?>
      <div class="alert alert-info" style="flex-direction:column; align-items:stretch; gap:12px;">
        <div>
          <strong style="font-size:1.05rem;">Pagamento com Cartão de Crédito — <?= money($order['total']) ?></strong>
          <p class="text-xs text-muted" style="margin:4px 0 0;">O checkout online de cartão desta loja está em <strong>modo de teste</strong> (sem token de produção do Mercado Pago). Você pode pagar agora mesmo via <strong>Pix</strong> abaixo ou finalizar pelo WhatsApp da loja.</p>
        </div>
        <?php if ($pixCode !== ''): ?>
          <div style="text-align:center;">
            <img src="<?= e($qrImgSrc) ?>" alt="QR Code Pix" style="width:185px; height:185px; margin:0 auto; border-radius:12px; background:#FFFFFF; padding:8px; border:1px solid var(--gp-border);">
          </div>
          <div class="code-box"><?= e($pixCode) ?></div>
          <div class="flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm" data-copy-text="<?= e($pixCode) ?>">
              <i data-lucide="copy" width="14" height="14"></i> Pagar com Pix Copia e Cola
            </button>
            <?php if (!empty($store['whatsapp'])): ?>
              <a href="https://wa.me/<?= e($store['whatsapp']) ?>?text=<?= urlencode('Olá! Fiz o pedido ' . $order['order_number'] . ' (' . money($order['total']) . ') e gostaria do link de pagamento no cartão.') ?>" target="_blank" rel="noopener" class="btn btn-success btn-sm">
                <i data-lucide="message-circle" width="14" height="14"></i> Pedir link do cartão no WhatsApp
              </a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php elseif ($pixCode !== ''): ?>
      <div class="alert alert-info" style="flex-direction:column; align-items:stretch; gap:12px;">
        <div style="text-align:center;">
          <strong style="font-size:1.05rem;">Pague agora via Pix — <?= money($order['total']) ?></strong>
          <p class="text-xs text-muted" style="margin:4px 0 0;">Abra o aplicativo do seu banco, escaneie o QR Code ou use o código Pix Copia e Cola abaixo.</p>
        </div>

        <?php if ($qrImgSrc !== ''): ?>
          <div style="text-align:center;">
            <img src="<?= e($qrImgSrc) ?>" alt="QR Code Pix do pedido <?= e($order['order_number']) ?>" style="width:210px; height:210px; margin:0 auto; border-radius:12px; background:#FFFFFF; padding:8px; border:1px solid var(--gp-border);">
          </div>
        <?php endif; ?>

        <?php if ($pixKeyDisplay !== ''): ?>
          <div style="background:#FFFFFF; border:1px solid var(--gp-border); border-radius:8px; padding:10px 14px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
            <div>
              <div class="text-xs text-muted">Chave Pix da loja (<?= e($store['pix_beneficiary_name'] ?: $store['name']) ?>)</div>
              <strong class="text-sm"><?= e($pixKeyDisplay) ?></strong>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" data-copy-text="<?= e($pixKeyDisplay) ?>">Copiar chave Pix</button>
          </div>
        <?php endif; ?>

        <div>
          <div class="text-xs font-semibold mb-1">Pix Copia e Cola (valor já preenchido):</div>
          <div class="code-box"><?= e($pixCode) ?></div>
          <div class="flex flex-wrap gap-2 mt-2">
            <button type="button" class="btn btn-primary btn-sm" data-copy-text="<?= e($pixCode) ?>">
              <i data-lucide="copy" width="14" height="14"></i> Copiar código Pix Copia e Cola
            </button>
            <?php if (!empty($store['whatsapp'])): ?>
              <a href="https://wa.me/<?= e($store['whatsapp']) ?>?text=<?= urlencode('Olá! Acabei de fazer o pedido ' . $order['order_number'] . ' no valor de ' . money($order['total']) . ' e estou enviando o comprovante do Pix.') ?>" target="_blank" rel="noopener" class="btn btn-success btn-sm">
                <i data-lucide="message-circle" width="14" height="14"></i> Enviar comprovante no WhatsApp
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <h3 class="mt-4 mb-3">Itens do pedido</h3>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Produto</th><th>Qtd.</th><th style="text-align:right;">Total</th></tr></thead>
        <tbody>
          <?php foreach ($order['items'] as $it): ?>
            <tr>
              <td><?= e($it['product_name']) ?></td>
              <td><?= (int) $it['quantity'] ?></td>
              <td style="text-align:right;" class="font-semibold"><?= money($it['total_price']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div style="max-width:300px; margin:16px 0 0 auto; display:grid; gap:6px;">
      <div class="flex justify-between text-sm"><span class="text-muted">Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
      <?php if ((float) $order['discount_total'] > 0): ?>
        <div class="flex justify-between text-sm text-success"><span>Desconto</span><span>- <?= money($order['discount_total']) ?></span></div>
      <?php endif; ?>
      <div class="flex justify-between text-sm"><span class="text-muted">Frete</span><span><?= money($order['shipping_total']) ?></span></div>
      <div class="flex justify-between font-bold" style="font-size:1.15rem; border-top:1px solid var(--gp-border); padding-top:8px;">
        <span>Total</span><span><?= money($order['total']) ?></span>
      </div>
    </div>

    <div class="mt-4" style="text-align:center;">
      <a href="<?= e(store_url($store)) ?>" class="btn btn-secondary">Voltar para <?= e($store['name']) ?></a>
    </div>
  </div>
</section>

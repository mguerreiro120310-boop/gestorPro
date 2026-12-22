<div class="two-col-equal mb-4">
  <div class="card">
    <h3 class="card-title mb-3">Dados gerais e contato da loja</h3>
    <form method="POST" action="/painel/configuracoes/geral">
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Nome da loja *</label>
          <input type="text" name="store_name" class="form-control" minlength="2" maxlength="100" data-counter value="<?= e($store['name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Status da vitrine</label>
          <select name="status" class="form-select">
            <option value="active" <?= $store['status'] === 'active' ? 'selected' : '' ?>>Aberta para vendas</option>
            <option value="maintenance" <?= $store['status'] === 'maintenance' ? 'selected' : '' ?>>Em manutenção (pausada)</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">E-mail de atendimento</label>
          <input type="email" name="contact_email" class="form-control" maxlength="150" value="<?= e($store['contact_email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Telefone fixo ou celular</label>
          <input type="tel" name="contact_phone" class="form-control" inputmode="numeric" maxlength="15" data-mask="phone" value="<?= e($store['contact_phone'] ?? '') ?>" placeholder="(11) 99999-0000">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">WhatsApp com DDI (10 a 13 números)</label>
          <input type="text" name="whatsapp" class="form-control" inputmode="numeric" maxlength="13" data-mask="digits" data-max-digits="13" value="<?= e($store['whatsapp'] ?? '') ?>" placeholder="5511999990000">
        </div>
        <div class="form-group">
          <label class="form-label">Instagram</label>
          <input type="text" name="instagram" class="form-control" maxlength="40" value="<?= e($store['instagram'] ?? '') ?>" placeholder="@sualoja">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Endereço físico / ponto de retirada</label>
        <input type="text" name="address" class="form-control" maxlength="200" data-counter value="<?= e($store['address'] ?? '') ?>">
      </div>
      <button type="submit" class="btn btn-primary">Salvar dados gerais</button>
    </form>
  </div>

  <div class="card">
    <h3 class="card-title mb-2">Recebimento de pagamentos (Pix e Mercado Pago)</h3>
    <p class="text-xs text-muted mb-3">
      Informe sua <strong>Chave Pix</strong> para gerar QR Code e Pix Copia e Cola imediatamente na finalização do pedido — ou conecte sua conta do Mercado Pago para aprovação automática.
    </p>
    <form method="POST" action="/painel/configuracoes/pagamentos">
      <?= csrf_field() ?>
      <div style="background:var(--gp-bg); border:1px solid var(--gp-border); border-radius:10px; padding:14px; margin-bottom:16px;">
        <strong class="text-sm" style="display:block; margin-bottom:10px;">Pix direto da loja (QR Code + Copia e Cola)</strong>
        <div class="form-group">
          <label class="form-label">Sua Chave Pix (CPF, CNPJ, E-mail, Celular ou Aleatória)</label>
          <input type="text" name="pix_key" class="form-control" maxlength="140" value="<?= e($store['pix_key'] ?? '') ?>" placeholder="Ex.: contato@minhaloja.com.br ou 11999990000">
        </div>
        <div class="form-row">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Nome do recebedor (como aparece no banco)</label>
            <input type="text" name="pix_beneficiary_name" class="form-control" maxlength="60" value="<?= e($store['pix_beneficiary_name'] ?? '') ?>" placeholder="Ex.: JOAO SILVA COMERCIO">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Cidade</label>
            <input type="text" name="pix_city" class="form-control" maxlength="40" value="<?= e($store['pix_city'] ?? '') ?>" placeholder="Ex.: Sao Paulo">
          </div>
        </div>
      </div>

      <details style="margin-bottom:14px;">
        <summary style="cursor:pointer; font-weight:600; font-size:0.88rem; color:var(--gp-navy);">Integração automática com Mercado Pago (opcional — Cartão, Boleto e Pix automático)</summary>
        <div class="mt-3">
          <div class="form-group">
            <label class="form-label">Public Key (Mercado Pago)</label>
            <input type="text" name="mp_public_key" class="form-control" maxlength="180" value="<?= e($store['mp_public_key'] ?? '') ?>" placeholder="APP_USR-...">
          </div>
          <div class="form-group">
            <label class="form-label">Access Token <?= $hasMpToken ? '<span class="badge badge-success">Salvo com segurança</span>' : '' ?></label>
            <div class="pw-wrap">
              <input type="password" name="mp_access_token" class="form-control" maxlength="220" placeholder="<?= $hasMpToken ? 'Deixe em branco para manter o atual' : 'APP_USR-...' ?>">
              <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar token"><i data-lucide="eye" width="17" height="17"></i></button>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Assinatura Secreta do Webhook <?= $hasMpWebhookSecret ? '<span class="badge badge-success">Salva</span>' : '' ?></label>
            <div class="pw-wrap">
              <input type="password" name="mp_webhook_secret" class="form-control" maxlength="220" placeholder="<?= $hasMpWebhookSecret ? 'Deixe em branco para manter' : 'Chave secreta do webhook' ?>">
              <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar segredo"><i data-lucide="eye" width="17" height="17"></i></button>
            </div>
            <span class="form-hint">URL para cadastrar no Mercado Pago: <code><?= e(config('url')) ?>/webhooks/mercadopago?store_id=<?= (int) $store['id'] ?></code></span>
          </div>
          <?php if ($hasMpToken || $hasMpWebhookSecret): ?>
            <label class="form-check text-xs text-danger mb-2">
              <input type="checkbox" name="clear_mp_credentials" value="1"> Limpar credenciais salvas do Mercado Pago (usar apenas Pix direto)
            </label>
          <?php endif; ?>
        </div>
      </details>
      <div class="flex flex-wrap gap-4 mb-3">
        <label class="form-check"><input type="checkbox" name="enable_pix" value="1" <?= !empty($store['enable_pix']) ? 'checked' : '' ?>> Aceitar Pix</label>
        <label class="form-check"><input type="checkbox" name="enable_credit_card" value="1" <?= !empty($store['enable_credit_card']) ? 'checked' : '' ?>> Aceitar Cartão</label>
        <label class="form-check"><input type="checkbox" name="enable_boleto" value="1" <?= !empty($store['enable_boleto']) ? 'checked' : '' ?>> Aceitar Boleto</label>
      </div>
      <button type="submit" class="btn btn-primary">Salvar configurações de pagamento</button>
    </form>
  </div>
</div>

<div class="card">
  <h3 class="card-title mb-3">Frete e formas de entrega</h3>
  <div class="two-col-grid">
    <div>
      <?php if ($shippingMethods === []): ?>
        <p class="text-sm text-muted">Nenhuma forma de entrega cadastrada.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="table">
            <thead><tr><th>Método</th><th>Tipo</th><th>Taxa</th><th>Prazo</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($shippingMethods as $sm): ?>
                <tr>
                  <td>
                    <strong><?= e($sm['name']) ?></strong>
                    <?php if (!empty($sm['description'])): ?><div class="text-xs text-muted"><?= e($sm['description']) ?></div><?php endif; ?>
                  </td>
                  <td class="text-xs"><?= e($sm['type']) ?></td>
                  <td class="font-semibold">
                    <?= (float) $sm['price'] <= 0 ? 'Grátis' : money($sm['price']) ?>
                    <?php if ($sm['type'] === 'free_above' && $sm['free_above_amount']): ?>
                      <div class="text-xs text-success">Grátis acima de <?= money($sm['free_above_amount']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="text-xs text-muted"><?= e($sm['estimated_days'] ?: '—') ?></td>
                  <td style="text-align:right;">
                    <form method="POST" action="/painel/configuracoes/entregas/<?= (int) $sm['id'] ?>/excluir" data-confirm="Remover esta forma de entrega?">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-danger-outline btn-sm">Remover</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div>
      <h4 class="mb-3">Adicionar forma de entrega</h4>
      <form method="POST" action="/painel/configuracoes/entregas">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Nome exibido ao cliente *</label>
          <input type="text" name="name" class="form-control" minlength="2" maxlength="80" data-counter placeholder="Ex.: Motoboy Local / Correios PAC" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Modalidade</label>
            <select name="type" class="form-select">
              <option value="fixed">Frete fixo</option>
              <option value="local">Entrega local</option>
              <option value="free_above">Frete grátis acima de valor</option>
              <option value="pickup">Retirada na loja (sem frete)</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Valor da taxa (R$)</label>
            <input type="number" step="0.01" min="0" max="9999.99" name="price" class="form-control" value="0">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Grátis a partir de (R$)</label>
            <input type="number" step="0.01" min="0.01" max="999999.99" name="free_above_amount" class="form-control" placeholder="Ex.: 200,00">
          </div>
          <div class="form-group">
            <label class="form-label">Prazo estimado</label>
            <input type="text" name="estimated_days" class="form-control" maxlength="50" placeholder="Ex.: 2 a 4 dias úteis">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Cidades ou regiões atendidas (opcional)</label>
          <input type="text" name="regions" class="form-control" maxlength="250" placeholder="Ex.: São Paulo, Campinas, Santos">
        </div>
        <button type="submit" class="btn btn-secondary btn-block">Adicionar forma de entrega</button>
      </form>
    </div>
  </div>
</div>

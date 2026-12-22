<?php if (empty($plan['coupons_allowed'])): ?>
  <div class="alert alert-warning">
    <div>
      <strong>Recurso disponível a partir do plano Profissional.</strong><br>
      Seu plano atual é <strong><?= e($plan['plan_name']) ?></strong>. <a href="/painel/assinatura" class="font-semibold">Conheça os planos</a> para criar cupons promocionais.
    </div>
  </div>
<?php endif; ?>

<div class="two-col-grid">
  <div class="card" style="padding:0; overflow:hidden;">
    <div style="padding:18px 20px; border-bottom:1px solid var(--gp-border);"><h3 class="card-title" style="margin:0;">Cupons da loja</h3></div>
    <?php if ($coupons === []): ?>
      <div class="empty-state">
        <div class="empty-state-icon"><i data-lucide="ticket-percent" width="24" height="24"></i></div>
        <h3>Nenhum cupom criado ainda</h3>
        <p class="text-sm">Crie códigos como <code>BEMVINDO10</code> para divulgar no Instagram ou WhatsApp.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="table">
          <thead><tr><th>Código</th><th>Desconto</th><th>Usos</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($coupons as $c): ?>
              <tr>
                <td><strong><?= e($c['code']) ?></strong></td>
                <td><?= $c['type'] === 'percent' ? number_format((float) $c['value'], 0) . '%' : money($c['value']) ?></td>
                <td class="text-xs"><?= (int) $c['used_count'] ?><?= $c['max_uses'] ? ' / ' . (int) $c['max_uses'] : '' ?></td>
                <td><span class="badge <?= !empty($c['is_active']) ? 'badge-success' : 'badge-neutral' ?>"><?= !empty($c['is_active']) ? 'Ativo' : 'Pausado' ?></span></td>
                <td style="text-align:right; white-space:nowrap;">
                  <form method="POST" action="/painel/cupons/<?= (int) $c['id'] ?>/status" style="display:inline;" data-no-loading>
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-secondary btn-sm"><?= !empty($c['is_active']) ? 'Pausar' : 'Ativar' ?></button>
                  </form>
                  <form method="POST" action="/painel/cupons/<?= (int) $c['id'] ?>/excluir" style="display:inline;" data-confirm="Excluir este cupom?">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger-outline btn-sm">Excluir</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3 class="card-title mb-3">Criar novo cupom</h3>
    <form method="POST" action="/painel/cupons">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Código do cupom (3 a 25 caracteres) *</label>
        <input type="text" name="code" class="form-control" minlength="3" maxlength="25" data-mask="code" data-counter placeholder="Ex.: BEMVINDO10" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Tipo *</label>
          <select name="type" class="form-select">
            <option value="percent">Percentual (%)</option>
            <option value="fixed">Valor fixo (R$)</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Valor *</label>
          <input type="number" step="0.01" min="0.01" max="99999.99" name="value" class="form-control" placeholder="10" required>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Compra mínima (R$)</label>
          <input type="number" step="0.01" min="0" max="999999.99" name="min_order_amount" class="form-control" value="0">
        </div>
        <div class="form-group">
          <label class="form-label">Limite máximo de usos</label>
          <input type="number" min="1" max="100000" name="max_uses" class="form-control" placeholder="Sem limite">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Data de validade (opcional)</label>
        <input type="date" name="expires_at" class="form-control">
      </div>
      <button type="submit" class="btn btn-primary btn-block" <?= empty($plan['coupons_allowed']) ? 'disabled' : '' ?>>Criar cupom</button>
    </form>
  </div>
</div>

<div class="ux-guide-banner mb-4">
  <div class="ux-guide-icon"><i data-lucide="shield-check" width="22" height="22"></i></div>
  <div>
    <strong>Painel do Administrador da Plataforma</strong>
    <p class="text-sm text-muted" style="margin:2px 0 0;">Configure preços mensais/anuais, limites de produtos e lojas, e recursos liberados em cada plano comercial do GestorPro.</p>
  </div>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(310px, 1fr)); gap:20px;">
  <?php foreach ($plans as $plan): ?>
    <div class="card">
      <div class="flex items-center justify-between mb-3">
        <h3 class="card-title"><?= e($plan['name']) ?> <span class="text-xs text-muted">(<?= e($plan['slug']) ?>)</span></h3>
        <span class="badge <?= !empty($plan['is_active']) ? 'badge-success' : 'badge-neutral' ?>"><?= !empty($plan['is_active']) ? 'Ativo' : 'Oculto' ?></span>
      </div>

      <form method="POST" action="/painel/plataforma/planos/<?= (int) $plan['id'] ?>">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Nome comercial *</label>
          <input type="text" name="name" class="form-control" maxlength="60" value="<?= e($plan['name']) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Descrição curta</label>
          <input type="text" name="description" class="form-control" maxlength="250" value="<?= e($plan['description'] ?? '') ?>">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Mensal (R$)</label>
            <input type="number" step="0.01" min="0" max="99999.99" name="price_monthly" class="form-control" value="<?= e($plan['price_monthly']) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Anual (R$)</label>
            <input type="number" step="0.01" min="0" max="999999.99" name="price_yearly" class="form-control" value="<?= e($plan['price_yearly']) ?>" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Máx. lojas</label>
            <input type="number" min="1" max="1000" name="max_stores" class="form-control" value="<?= (int) $plan['max_stores'] ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Máx. produtos</label>
            <input type="number" min="1" max="500000" name="max_products" class="form-control" value="<?= (int) $plan['max_products'] ?>" required>
          </div>
        </div>

        <div style="display:grid; gap:6px; margin-bottom:14px;">
          <label class="form-check text-sm"><input type="checkbox" name="custom_domain_allowed" value="1" <?= !empty($plan['custom_domain_allowed']) ? 'checked' : '' ?>> Permitir domínio próprio</label>
          <label class="form-check text-sm"><input type="checkbox" name="coupons_allowed" value="1" <?= !empty($plan['coupons_allowed']) ? 'checked' : '' ?>> Permitir cupons promocionais</label>
          <label class="form-check text-sm"><input type="checkbox" name="advanced_reports" value="1" <?= !empty($plan['advanced_reports']) ? 'checked' : '' ?>> Relatórios avançados e CSV</label>
          <label class="form-check text-sm"><input type="checkbox" name="priority_support" value="1" <?= !empty($plan['priority_support']) ? 'checked' : '' ?>> Suporte prioritário</label>
          <label class="form-check text-sm"><input type="checkbox" name="is_active" value="1" <?= !empty($plan['is_active']) ? 'checked' : '' ?>> Plano disponível para contratação</label>
        </div>

        <div class="form-group">
          <label class="form-label">Benefícios listados (1 por linha)</label>
          <textarea name="features_text" class="form-textarea" rows="4" maxlength="900"><?= e(implode("\n", $plan['features'] ?? [])) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Salvar plano <?= e($plan['name']) ?></button>
      </form>
    </div>
  <?php endforeach; ?>
</div>

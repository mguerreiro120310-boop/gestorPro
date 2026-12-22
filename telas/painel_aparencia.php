<div class="ux-guide-banner mb-4">
  <div class="ux-guide-icon"><i data-lucide="palette" width="20" height="20"></i></div>
  <div class="text-sm">
    <strong>Deixe a loja com a cara da sua marca:</strong> Altere os textos e as cores abaixo e acompanhe a pré-visualização ao vivo antes de salvar.
  </div>
</div>

<div class="card mb-4" id="appearanceLivePreview" style="border-radius:16px; padding:28px 26px; color:#FFFFFF; background:linear-gradient(135deg, <?= e($store['secondary_color'] ?? '#14233B') ?> 0%, <?= e($store['primary_color'] ?? '#2563EB') ?> 100%);">
  <span class="badge" style="background:rgba(255,255,255,0.18); color:#FFF; margin-bottom:10px;">Pré-visualização do banner da sua loja</span>
  <h2 data-prev-title style="color:#FFF; font-size:1.45rem; margin-bottom:6px;"><?= e($store['banner_title'] ?: 'Bem-vindo à ' . $store['name']) ?></h2>
  <p data-prev-sub style="color:rgba(255,255,255,0.9); font-size:0.94rem; max-width:560px; margin-bottom:16px;"><?= e($store['banner_subtitle'] ?: 'Produtos selecionados com compra segura.') ?></p>
  <span data-prev-cta class="btn btn-sm" style="background:#FFFFFF; color:<?= e($store['secondary_color'] ?? '#14233B') ?>; pointer-events:none;"><?= e($store['banner_cta_text'] ?? 'Ver produtos') ?></span>
</div>

<form method="POST" action="/painel/aparencia" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="two-col-grid">
    <div class="card">
      <h3 class="card-title mb-3">Textos da página inicial</h3>
      <div class="form-group">
        <label class="form-label">Frase principal do banner</label>
        <input type="text" name="banner_title" class="form-control" maxlength="100" data-counter value="<?= e($store['banner_title'] ?? '') ?>" placeholder="Ex.: Novidades da temporada com entrega rápida">
      </div>
      <div class="form-group">
        <label class="form-label">Texto complementar do banner</label>
        <textarea name="banner_subtitle" class="form-textarea" rows="3" maxlength="220" data-counter><?= e($store['banner_subtitle'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Texto do botão do banner</label>
        <input type="text" name="banner_cta_text" class="form-control" maxlength="35" data-counter value="<?= e($store['banner_cta_text'] ?? 'Ver produtos') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Apresentação da loja (exibida no rodapé)</label>
        <textarea name="store_description" class="form-textarea" rows="3" maxlength="500" data-counter><?= e($store['store_description'] ?? '') ?></textarea>
      </div>
    </div>

    <div style="display:grid; gap:18px;">
      <div class="card">
        <h3 class="card-title mb-3">Cores, logotipo e foto de capa</h3>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Cor de destaque (botões e preços)</label>
            <input type="color" name="primary_color" class="form-control" style="height:44px; padding:4px; cursor:pointer;" value="<?= e($store['primary_color'] ?? '#2563EB') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Cor escura (banner e rodapé)</label>
            <input type="color" name="secondary_color" class="form-control" style="height:44px; padding:4px; cursor:pointer;" value="<?= e($store['secondary_color'] ?? '#14233B') ?>">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Logotipo da loja (JPG, PNG ou WEBP)</label>
          <?php if (!empty($store['logo_path'])): ?>
            <img src="<?= e($store['logo_path']) ?>" alt="Logo atual" style="height:48px; margin-bottom:8px; border-radius:6px; border:1px solid var(--gp-border);">
          <?php endif; ?>
          <input type="file" name="logo" class="form-control" accept="image/jpeg,image/png,image/webp">
        </div>

        <div class="form-group">
          <label class="form-label">Imagem de fundo do banner (opcional)</label>
          <?php if (!empty($store['banner_path'])): ?>
            <img src="<?= e($store['banner_path']) ?>" alt="Banner atual" style="width:100%; max-height:110px; object-fit:cover; margin-bottom:8px; border-radius:8px;">
          <?php endif; ?>
          <input type="file" name="banner" class="form-control" accept="image/jpeg,image/png,image/webp">
        </div>

        <button type="submit" class="btn btn-primary btn-block btn-lg">Salvar aparência da loja</button>
      </div>
    </div>
  </div>
</form>

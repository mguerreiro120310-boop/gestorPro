<?php $isEdit = $product !== null; ?>
<div class="flex items-center justify-between flex-wrap gap-3 mb-3">
  <div>
    <a href="/painel/produtos" class="text-sm">&larr; Voltar para produtos</a>
    <h2 style="margin:4px 0 0;"><?= $isEdit ? 'Editar produto' : 'Cadastrar novo produto' ?></h2>
  </div>
  <?php if ($isEdit): ?>
    <a href="<?= e(store_url($store, 'produto/' . $product['slug'])) ?>" target="_blank" class="btn btn-secondary btn-sm">
      <i data-lucide="external-link" width="15" height="15"></i> Visualizar na loja
    </a>
  <?php endif; ?>
</div>

<div class="ux-guide-banner mb-4">
  <div class="ux-guide-icon"><i data-lucide="lightbulb" width="20" height="20"></i></div>
  <div class="text-sm">
    <strong>Dica rápida:</strong> Apenas o <strong>nome</strong>, o <strong>preço</strong> e o <strong>estoque inicial</strong> são obrigatórios. Fotos nítidas e uma descrição clara aumentam suas vendas!
  </div>
</div>

<form method="POST" action="<?= $isEdit ? '/painel/produtos/' . (int) $product['id'] . '/editar' : '/painel/produtos/novo' ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="two-col-grid">
    <div class="card">
      <h3 class="card-title mb-3">1. Apresentação e preço</h3>
      <div class="form-group">
        <label class="form-label">Nome do produto *</label>
        <input type="text" name="name" class="form-control" minlength="2" maxlength="140" data-counter value="<?= e($product['name'] ?? '') ?>" placeholder="Ex.: Camiseta Algodão Egípcio Azul Marinho" required>
      </div>
      <div class="form-group">
        <label class="form-label">Descrição para o cliente</label>
        <textarea name="description" class="form-textarea" rows="5" maxlength="4000" data-counter placeholder="Conte os detalhes do produto: material, medidas, como usar, garantia..."><?= e($product['description'] ?? '') ?></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Preço normal (R$) *</label>
          <input type="number" step="0.01" min="0.01" max="999999.99" name="price" data-product-price class="form-control" value="<?= e($product['price'] ?? '') ?>" placeholder="0,00" required>
        </div>
        <div class="form-group">
          <label class="form-label">Preço promocional (R$)</label>
          <input type="number" step="0.01" min="0.01" max="999999.99" name="promo_price" data-product-promo class="form-control" value="<?= e($product['promo_price'] ?? '') ?>" placeholder="Opcional">
          <span class="form-hint" id="productDiscountPreview">Deixe em branco caso o produto não esteja em promoção.</span>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Código interno (SKU)</label>
          <input type="text" name="sku" class="form-control" maxlength="40" data-mask="code" value="<?= e($product['sku'] ?? '') ?>" placeholder="Ex.: CAM-AZUL-01">
          <span class="form-hint">Opcional. Código seu para localizar o item no estoque.</span>
        </div>
        <div class="form-group">
          <label class="form-label">Código de barras (EAN / GTIN)</label>
          <input type="text" name="barcode" class="form-control" inputmode="numeric" maxlength="14" data-mask="digits" data-max-digits="14" value="<?= e($product['barcode'] ?? '') ?>" placeholder="Ex.: 7891234567890">
          <span class="form-hint">Opcional. Apenas números (8 a 14 dígitos).</span>
        </div>
      </div>

      <details style="margin-top:10px; border-top:1px solid var(--gp-border); padding-top:14px;">
        <summary style="cursor:pointer; font-weight:600; font-size:0.9rem; color:var(--gp-navy);">
          Peso e medidas da embalagem (opcional — para envio pelos Correios/transportadora)
        </summary>
        <div class="form-row-3 mt-3">
          <div class="form-group">
            <label class="form-label">Peso (kg)</label>
            <input type="number" step="0.001" min="0" max="500" name="weight_kg" class="form-control" value="<?= e($product['weight_kg'] ?? '') ?>" placeholder="Ex.: 0.350">
          </div>
          <div class="form-group">
            <label class="form-label">Largura (cm)</label>
            <input type="number" step="0.01" min="0" max="300" name="width_cm" class="form-control" value="<?= e($product['width_cm'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Altura (cm)</label>
            <input type="number" step="0.01" min="0" max="300" name="height_cm" class="form-control" value="<?= e($product['height_cm'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group" style="max-width:220px; margin-bottom:0;">
          <label class="form-label">Comprimento (cm)</label>
          <input type="number" step="0.01" min="0" max="300" name="length_cm" class="form-control" value="<?= e($product['length_cm'] ?? '') ?>">
        </div>
      </details>
    </div>

    <div style="display:grid; gap:18px;">
      <div class="card">
        <h3 class="card-title mb-3">2. Categoria e estoque</h3>
        <div class="form-group">
          <div class="flex items-center justify-between" style="margin-bottom:6px;">
            <label class="form-label" style="margin:0;">Categoria</label>
            <a href="/painel/categorias" class="text-xs font-semibold">+ Criar categoria</a>
          </div>
          <select name="category_id" class="form-select">
            <option value="">Sem categoria</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['id'] ?>" <?= (string) ($product['category_id'] ?? '') === (string) $cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">Visibilidade na loja</label>
          <select name="status" class="form-select">
            <option value="active" <?= ($product['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Visível na loja (pronto para venda)</option>
            <option value="inactive" <?= ($product['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Pausado (oculto para clientes)</option>
            <option value="draft" <?= ($product['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Rascunho (terminar depois)</option>
          </select>
        </div>

        <?php if (!$isEdit): ?>
          <div class="form-group">
            <label class="form-label">Quantidade atual em estoque *</label>
            <input type="number" min="0" max="999999" name="stock_quantity" class="form-control" value="10" required>
            <span class="form-hint">O sistema desconta automaticamente a cada venda realizada.</span>
          </div>
        <?php else: ?>
          <div class="alert alert-info" style="margin-bottom:14px;">
            <div>
              <strong>Saldo atual: <?= (int) $product['stock_quantity'] ?> unidade(s).</strong><br>
              <span class="text-xs">Precisa repor ou corrigir o saldo? <a href="/painel/estoque?produto=<?= (int) $product['id'] ?>" class="font-semibold">Ajustar no Controle de Estoque &rarr;</a></span>
            </div>
          </div>
        <?php endif; ?>

        <div class="form-group">
          <label class="form-label">Avisar quando restarem (estoque mínimo)</label>
          <input type="number" min="0" max="999999" name="low_stock_threshold" class="form-control" value="<?= e($product['low_stock_threshold'] ?? 5) ?>">
          <span class="form-hint">Mostraremos um alerta no painel para você não ficar sem mercadoria.</span>
        </div>

        <label class="form-check">
          <input type="checkbox" name="is_featured" value="1" <?= !empty($product['is_featured']) ? 'checked' : '' ?>>
          <span>Mostrar na vitrine de <strong>Destaques</strong> da página inicial</span>
        </label>
      </div>

      <div class="card">
        <h3 class="card-title mb-2">3. Fotos do produto</h3>
        <p class="text-xs text-muted">Você pode selecionar várias fotos de uma vez (JPG, PNG, WEBP ou GIF até 5MB cada).</p>
        <div class="form-group">
          <input type="file" name="images[]" data-image-preview="newUploadPreviews" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
          <div id="newUploadPreviews" class="upload-preview-grid"></div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">
          <i data-lucide="check" width="18" height="18"></i>
          <?= $isEdit ? 'Salvar alterações do produto' : 'Publicar produto na loja' ?>
        </button>
      </div>
    </div>
  </div>
</form>

<?php if ($isEdit && !empty($product['images'])): ?>
  <div class="card mt-4">
    <h3 class="card-title mb-3">Fotos já salvas neste produto (<?= count($product['images']) ?>)</h3>
    <div class="img-gallery-grid">
      <?php foreach ($product['images'] as $img): ?>
        <div class="img-gallery-item">
          <img src="<?= e($img['file_path']) ?>" alt="">
          <?php if (!empty($img['is_primary'])): ?>
            <span class="badge badge-primary mb-2">Foto de capa</span>
          <?php else: ?>
            <form method="POST" action="/painel/produtos/<?= (int) $product['id'] ?>/imagens/<?= (int) $img['id'] ?>/principal" class="mb-2">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn-secondary btn-sm btn-block">Usar como capa</button>
            </form>
          <?php endif; ?>
          <form method="POST" action="/painel/produtos/<?= (int) $product['id'] ?>/imagens/<?= (int) $img['id'] ?>/excluir" data-confirm="Remover esta imagem?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger-outline btn-sm btn-block">Remover</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

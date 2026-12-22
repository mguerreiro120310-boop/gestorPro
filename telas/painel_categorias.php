<div class="ux-guide-banner mb-4">
  <div class="ux-guide-icon"><i data-lucide="tags" width="20" height="20"></i></div>
  <div class="text-sm">
    <strong>Como funcionam as categorias?</strong> Elas formam o menu do topo da sua loja virtual (ex.: <em>Roupas, Calçados, Promoções</em>) para que seus clientes encontrem o que procuram rapidamente.
  </div>
</div>

<div class="two-col-grid">
  <div class="card">
    <h3 class="card-title mb-3">Categorias cadastradas (<?= count($categories) ?>)</h3>
    <?php if ($categories === []): ?>
      <div class="empty-state">
        <div class="empty-state-icon"><i data-lucide="tags" width="24" height="24"></i></div>
        <h3>Nenhuma categoria criada</h3>
        <p class="text-sm">Use o formulário ao lado para criar sua primeira categoria.</p>
      </div>
    <?php else: ?>
      <div style="display:grid; gap:14px;">
        <?php foreach ($categories as $cat): ?>
          <div style="border:1px solid var(--gp-border); border-radius:10px; padding:14px;">
            <form method="POST" action="/painel/categorias/<?= (int) $cat['id'] ?>/editar">
              <?= csrf_field() ?>
              <div class="form-row">
                <div class="form-group" style="margin-bottom:8px;">
                  <label class="form-label text-xs">Nome (máx. 80)</label>
                  <input type="text" name="name" class="form-control" minlength="2" maxlength="80" value="<?= e($cat['name']) ?>" required>
                </div>
                <div class="form-group" style="margin-bottom:8px;">
                  <label class="form-label text-xs">Posição no menu</label>
                  <input type="number" min="-999" max="9999" name="sort_order" class="form-control" value="<?= (int) $cat['sort_order'] ?>">
                </div>
              </div>
              <div class="form-group" style="margin-bottom:10px;">
                <input type="text" name="description" class="form-control" maxlength="300" value="<?= e($cat['description'] ?? '') ?>" placeholder="Descrição curta opcional (máx. 300 caracteres)">
              </div>
              <div class="flex items-center justify-between flex-wrap gap-2">
                <div class="flex items-center gap-3">
                  <label class="form-check text-xs">
                    <input type="checkbox" name="is_active" value="1" <?= !empty($cat['is_active']) ? 'checked' : '' ?>> Visível no menu
                  </label>
                  <span class="badge badge-neutral"><?= (int) $cat['product_count'] ?> produto(s)</span>
                </div>
                <button type="submit" class="btn btn-soft btn-sm">Salvar</button>
              </div>
            </form>

            <form method="POST" action="/painel/categorias/<?= (int) $cat['id'] ?>/excluir" class="mt-3 pt-2" style="border-top:1px dashed var(--gp-border); padding-top:10px;" data-confirm="Confirmar exclusão da categoria <?= e($cat['name']) ?>?">
              <?= csrf_field() ?>
              <div class="flex items-center justify-between flex-wrap gap-2">
                <?php if ((int) $cat['product_count'] > 0): ?>
                  <div class="flex items-center flex-wrap gap-2">
                    <select name="target_category_id" class="form-select" style="width:auto; padding:5px 8px; font-size:0.8rem;">
                      <option value="">Mover produtos para...</option>
                      <?php foreach ($categories as $other): if ((int) $other['id'] === (int) $cat['id']) continue; ?>
                        <option value="<?= (int) $other['id'] ?>"><?= e($other['name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <label class="form-check text-xs">
                      <input type="checkbox" name="confirm_unlink" value="1"> ou deixar sem categoria
                    </label>
                  </div>
                <?php else: ?>
                  <span class="text-xs text-muted">Sem produtos vinculados</span>
                <?php endif; ?>
                <button type="submit" class="btn btn-danger-outline btn-sm">Excluir</button>
              </div>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3 class="card-title mb-3">Criar nova categoria</h3>
    <form method="POST" action="/painel/categorias">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Nome da categoria *</label>
        <input type="text" name="name" class="form-control" minlength="2" maxlength="80" data-counter placeholder="Ex.: Eletrônicos, Roupas, Casa..." required>
      </div>
      <div class="form-group">
        <label class="form-label">Descrição opcional</label>
        <textarea name="description" class="form-textarea" rows="3" maxlength="300" data-counter placeholder="Breve frase exibida no topo da categoria"></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Ordem no menu (menor número aparece primeiro)</label>
        <input type="number" min="-999" max="9999" name="sort_order" class="form-control" value="1">
      </div>
      <div class="form-group">
        <label class="form-check">
          <input type="checkbox" name="is_active" value="1" checked> Exibir no menu da loja virtual
        </label>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Criar categoria</button>
    </form>
  </div>
</div>

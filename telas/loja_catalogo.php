<section class="sf-section">
  <div class="flex items-center justify-between flex-wrap gap-3 mb-4">
    <div>
      <h1 style="font-size:1.7rem; margin:0;">Catálogo de produtos</h1>
      <p class="text-sm text-muted" style="margin:4px 0 0;"><?= (int) $result['total'] ?> produto(s) encontrado(s)</p>
    </div>

    <form method="GET" action="<?= e(store_url($store, 'catalogo')) ?>" class="flex items-center flex-wrap gap-2" data-no-loading>
      <?php if (!empty($filters['search'])): ?><input type="hidden" name="q" value="<?= e($filters['search']) ?>"><?php endif; ?>
      <select name="categoria" class="form-select" style="width:auto;" onchange="this.form.submit()">
        <option value="">Todas categorias</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= e($c['slug']) ?>" <?= ($filters['category_slug'] ?? '') === $c['slug'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="ordem" class="form-select" style="width:auto;" onchange="this.form.submit()">
        <option value="newest" <?= ($filters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Mais recentes</option>
        <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>Menor preço</option>
        <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>Maior preço</option>
        <option value="name_asc" <?= ($filters['sort'] ?? '') === 'name_asc' ? 'selected' : '' ?>>A - Z</option>
      </select>
    </form>
  </div>

  <?php if ($result['items'] === []): ?>
    <div class="card empty-state">
      <div class="empty-state-icon"><i data-lucide="search" width="24" height="24"></i></div>
      <h3>Nenhum produto encontrado</h3>
      <p class="text-sm">Tente buscar com outro termo ou limpar os filtros aplicados.</p>
      <a href="<?= e(store_url($store, 'catalogo')) ?>" class="btn btn-primary btn-sm mt-2">Ver todos os produtos</a>
    </div>
  <?php else: ?>
    <div class="sf-grid">
      <?php foreach ($result['items'] as $p): require __DIR__ . '/loja_produto_card.php'; endforeach; ?>
    </div>

    <?php if ($result['total_pages'] > 1): ?>
      <div class="flex items-center justify-between mt-4">
        <span class="text-sm text-muted">Página <?= (int) $result['page'] ?> de <?= (int) $result['total_pages'] ?></span>
        <div class="flex gap-2">
          <?php for ($pg = 1; $pg <= $result['total_pages']; $pg++): ?>
            <a href="<?= e(store_url($store, 'catalogo')) ?>?pagina=<?= $pg ?>&q=<?= urlencode($filters['search'] ?? '') ?>&categoria=<?= urlencode($filters['category_slug'] ?? '') ?>&ordem=<?= urlencode($filters['sort'] ?? 'newest') ?>"
               class="btn btn-sm <?= $pg === (int) $result['page'] ? 'btn-primary' : 'btn-secondary' ?>"><?= $pg ?></a>
          <?php endfor; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</section>

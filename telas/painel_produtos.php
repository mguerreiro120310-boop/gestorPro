<div class="flex items-center justify-between flex-wrap gap-3 mb-4">
  <div>
    <h2 style="margin:0;">Produtos</h2>
    <p class="text-sm text-muted" style="margin:2px 0 0;">
      <?= (int) $result['total'] ?> produto(s) encontrado(s) • Limite do plano <?= e($plan['plan_name']) ?>: <?= number_format((int) $plan['max_products'], 0, ',', '.') ?>
    </p>
  </div>
  <a href="/painel/produtos/novo" class="btn btn-primary">
    <i data-lucide="plus" width="17" height="17"></i> Novo produto
  </a>
</div>

<div class="card mb-4">
  <form method="GET" action="/painel/produtos" class="flex items-center flex-wrap gap-3" data-no-loading>
    <input type="text" name="q" value="<?= e($filters['search']) ?>" class="form-control" placeholder="Buscar por nome, SKU ou descrição..." style="flex:1; min-width:220px;">
    <select name="categoria" class="form-select" style="width:auto; min-width:170px;">
      <option value="">Todas categorias</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= (int) $cat['id'] ?>" <?= (string) $filters['category_id'] === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="status" class="form-select" style="width:auto;">
      <option value="">Todos status</option>
      <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Ativo</option>
      <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inativo</option>
      <option value="draft" <?= $filters['status'] === 'draft' ? 'selected' : '' ?>>Rascunho</option>
    </select>
    <select name="ordem" class="form-select" style="width:auto;">
      <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Mais recentes</option>
      <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Menor preço</option>
      <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Maior preço</option>
      <option value="stock_asc" <?= $filters['sort'] === 'stock_asc' ? 'selected' : '' ?>>Menor estoque</option>
    </select>
    <button type="submit" class="btn btn-secondary">Filtrar</button>
  </form>
</div>

<div class="card" style="padding:0; overflow:hidden;">
  <?php if ($result['items'] === []): ?>
    <div class="empty-state">
      <div class="empty-state-icon"><i data-lucide="package-plus" width="26" height="26"></i></div>
      <h3>Nenhum produto cadastrado</h3>
      <p class="text-sm">Adicione seu primeiro produto para começar a exibir itens na vitrine da sua loja.</p>
      <a href="/painel/produtos/novo" class="btn btn-primary mt-2">Cadastrar primeiro produto</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Produto</th>
            <th>Categoria</th>
            <th>Preço</th>
            <th>Estoque</th>
            <th>Status</th>
            <th style="text-align:right;">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($result['items'] as $p): ?>
            <tr>
              <td>
                <div class="flex items-center gap-3">
                  <?php if (!empty($p['primary_image'])): ?>
                    <img src="<?= e($p['primary_image']) ?>" alt="" class="thumb-sm">
                  <?php else: ?>
                    <span class="thumb-placeholder"><i data-lucide="image" width="18" height="18"></i></span>
                  <?php endif; ?>
                  <div>
                    <a href="/painel/produtos/<?= (int) $p['id'] ?>/editar" class="font-semibold" style="color:var(--gp-navy);"><?= e($p['name']) ?></a>
                    <div class="text-xs text-muted">
                      SKU: <?= e($p['sku'] ?: '—') ?>
                      <?php if (!empty($p['is_featured'])): ?> • <span style="color:var(--gp-primary);">Destaque</span><?php endif; ?>
                    </div>
                  </div>
                </div>
              </td>
              <td><?= e($p['category_name'] ?: 'Sem categoria') ?></td>
              <td>
                <?php if (!empty($p['promo_price']) && (float) $p['promo_price'] < (float) $p['price']): ?>
                  <strong class="text-success"><?= money($p['promo_price']) ?></strong>
                  <div class="text-xs text-muted" style="text-decoration:line-through;"><?= money($p['price']) ?></div>
                <?php else: ?>
                  <strong><?= money($p['price']) ?></strong>
                <?php endif; ?>
              </td>
              <td>
                <?php $low = (int) $p['stock_quantity'] <= (int) $p['low_stock_threshold']; ?>
                <span class="badge <?= (int) $p['stock_quantity'] <= 0 ? 'badge-danger' : ($low ? 'badge-warning' : 'badge-neutral') ?>">
                  <?= (int) $p['stock_quantity'] ?> un.
                </span>
              </td>
              <td>
                <span class="badge <?= $p['status'] === 'active' ? 'badge-success' : 'badge-neutral' ?>">
                  <?= $p['status'] === 'active' ? 'Ativo' : ($p['status'] === 'draft' ? 'Rascunho' : 'Inativo') ?>
                </span>
              </td>
              <td style="text-align:right; white-space:nowrap;">
                <a href="<?= e(store_url($store, 'produto/' . $p['slug'])) ?>" target="_blank" class="btn btn-secondary btn-sm" title="Ver na loja">
                  <i data-lucide="eye" width="14" height="14"></i>
                </a>
                <a href="/painel/produtos/<?= (int) $p['id'] ?>/editar" class="btn btn-soft btn-sm">Editar</a>
                <form method="POST" action="/painel/produtos/<?= (int) $p['id'] ?>/status" style="display:inline;" data-no-loading>
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-secondary btn-sm"><?= $p['status'] === 'active' ? 'Pausar' : 'Ativar' ?></button>
                </form>
                <form method="POST" action="/painel/produtos/<?= (int) $p['id'] ?>/excluir" style="display:inline;" data-confirm="Tem certeza que deseja excluir este produto?">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-danger-outline btn-sm">Excluir</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if (($result['total_pages'] ?? 1) > 1): ?>
      <div class="flex items-center justify-between flex-wrap gap-2" style="padding:14px 18px; border-top:1px solid var(--gp-border);">
        <span class="text-xs text-muted">Página <?= (int) $result['page'] ?> de <?= (int) $result['total_pages'] ?></span>
        <div class="flex gap-2">
          <?php for ($pg = 1; $pg <= (int) $result['total_pages']; $pg++): ?>
            <a href="/painel/produtos?pagina=<?= $pg ?>&q=<?= urlencode((string) $filters['search']) ?>&categoria=<?= urlencode((string) $filters['category_id']) ?>&status=<?= urlencode((string) $filters['status']) ?>&ordem=<?= urlencode((string) $filters['sort']) ?>"
               class="btn btn-sm <?= $pg === (int) $result['page'] ? 'btn-primary' : 'btn-secondary' ?>"><?= $pg ?></a>
          <?php endfor; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>

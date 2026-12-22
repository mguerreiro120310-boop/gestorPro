<?php
$hasPromo = !empty($product['promo_price']) && (float) $product['promo_price'] > 0 && (float) $product['promo_price'] < (float) $product['price'];
$effective = $hasPromo ? (float) $product['promo_price'] : (float) $product['price'];
$images = $product['images'] ?? [];
$mainImage = $images[0]['file_path'] ?? null;
?>
<div class="mt-4">
  <a href="<?= e(store_url($store, 'catalogo')) ?>" class="text-sm">&larr; Voltar ao catálogo</a>
</div>

<div class="sf-pdp-grid">
  <div>
    <div class="sf-gallery-main">
      <?php if ($mainImage): ?>
        <img src="<?= e($mainImage) ?>" alt="<?= e($product['name']) ?>" data-gallery-main>
      <?php else: ?>
        <div style="text-align:center; color:var(--gp-muted);">
          <i data-lucide="package" width="64" height="64" style="margin:0 auto 10px; opacity:0.4;"></i>
          <div class="text-sm">Imagem ilustrativa do produto</div>
        </div>
      <?php endif; ?>
    </div>
    <?php if (count($images) > 1): ?>
      <div class="sf-gallery-thumbs">
        <?php foreach ($images as $idx => $img): ?>
          <button type="button" data-gallery-thumb="<?= e($img['file_path']) ?>" class="<?= $idx === 0 ? 'active' : '' ?>">
            <img src="<?= e($img['file_path']) ?>" alt="">
          </button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div>
    <?php if (!empty($product['category_name'])): ?>
      <a href="<?= e(store_url($store, 'categoria/' . $product['category_slug'])) ?>" class="badge badge-primary mb-2"><?= e($product['category_name']) ?></a>
    <?php endif; ?>
    <h1 style="font-size:1.9rem; margin-bottom:8px;"><?= e($product['name']) ?></h1>
    <?php if (!empty($product['sku'])): ?>
      <div class="text-xs text-muted mb-3">SKU: <?= e($product['sku']) ?></div>
    <?php endif; ?>

    <div class="card mb-4">
      <div class="flex items-center gap-3" style="align-items:baseline;">
        <span style="font-size:2rem; font-weight:800; color:var(--store-primary);"><?= money($effective) ?></span>
        <?php if ($hasPromo): ?>
          <span class="sf-price-old" style="font-size:1.1rem;"><?= money($product['price']) ?></span>
          <span class="badge badge-danger">Promoção</span>
        <?php endif; ?>
      </div>

      <div class="mt-3 mb-3">
        <?php if ((int) $product['stock_quantity'] > 0): ?>
          <span class="badge badge-success">Em estoque (<?= (int) $product['stock_quantity'] ?> disponível)</span>
        <?php else: ?>
          <span class="badge badge-danger">Produto esgotado no momento</span>
        <?php endif; ?>
      </div>

      <?php if ((int) $product['stock_quantity'] > 0): ?>
        <?php if (store_customer((int) $store['id']) === null): ?>
          <div class="alert alert-info" style="margin-bottom:12px;">
            <span>Para comprar este produto, faça login ou crie sua conta gratuita nesta loja.</span>
          </div>
          <div class="flex flex-wrap gap-2">
            <a href="<?= e(store_url($store, 'entrar')) ?>" class="btn btn-primary btn-lg" style="flex:1;">
              <i data-lucide="log-in" width="17" height="17"></i> Entrar para comprar
            </a>
            <a href="<?= e(store_url($store, 'criar-conta')) ?>" class="btn btn-secondary btn-lg">Criar conta</a>
          </div>
        <?php else: ?>
          <form method="POST" action="<?= e(store_url($store, 'carrinho/adicionar')) ?>" class="flex items-center flex-wrap gap-3">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <div style="width:110px;">
              <label class="form-label text-xs">Quantidade</label>
              <input type="number" name="quantity" min="1" max="<?= min(999, (int) $product['stock_quantity']) ?>" value="1" class="form-control">
            </div>
            <div style="flex:1; padding-top:20px;">
              <button type="submit" class="btn btn-primary btn-lg btn-block">
                <i data-lucide="shopping-cart" width="18" height="18"></i> Adicionar ao carrinho
              </button>
            </div>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3 class="card-title mb-2">Descrição do produto</h3>
      <p class="text-sm text-muted" style="white-space:pre-line; margin-bottom:0;"><?= e($product['description'] ?: 'Sem descrição adicional.') ?></p>
    </div>
  </div>
</div>

<?php if (!empty($related)): ?>
  <section class="sf-section">
    <h2 class="mb-3">Você também pode gostar</h2>
    <div class="sf-grid">
      <?php foreach ($related as $p): require __DIR__ . '/loja_produto_card.php'; endforeach; ?>
    </div>
  </section>
<?php endif; ?>

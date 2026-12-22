<?php
$hasPromo = !empty($p['promo_price']) && (float) $p['promo_price'] > 0 && (float) $p['promo_price'] < (float) $p['price'];
$effective = $hasPromo ? (float) $p['promo_price'] : (float) $p['price'];
$outOfStock = (int) ($p['stock_quantity'] ?? 0) <= 0;
?>
<article class="sf-product-card">
  <a href="<?= e(store_url($store, 'produto/' . $p['slug'])) ?>" class="sf-product-img">
    <?php if ($hasPromo): ?>
      <?php $pct = round((1 - ($effective / (float) $p['price'])) * 100); ?>
      <span class="sf-promo-pill">-<?= (int) $pct ?>%</span>
    <?php endif; ?>
    <?php if (!empty($p['primary_image'])): ?>
      <img src="<?= e($p['primary_image']) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
    <?php else: ?>
      <div style="text-align:center; padding:16px;">
        <i data-lucide="package" width="38" height="38" style="margin:0 auto 6px; opacity:0.45;"></i>
        <div class="text-xs"><?= e($p['category_name'] ?: $store['name']) ?></div>
      </div>
    <?php endif; ?>
  </a>
  <div class="sf-product-body">
    <div class="sf-product-cat"><?= e($p['category_name'] ?: 'Geral') ?></div>
    <a href="<?= e(store_url($store, 'produto/' . $p['slug'])) ?>" class="sf-product-title"><?= e($p['name']) ?></a>
    <div class="sf-price-row">
      <span class="sf-price-now"><?= money($effective) ?></span>
      <?php if ($hasPromo): ?>
        <span class="sf-price-old"><?= money($p['price']) ?></span>
      <?php endif; ?>
    </div>
    <?php if ($outOfStock): ?>
      <span class="badge badge-neutral" style="justify-content:center; padding:8px;">Esgotado</span>
    <?php elseif (store_customer((int) $store['id']) === null): ?>
      <a href="<?= e(store_url($store, 'entrar')) ?>" class="btn btn-soft btn-sm btn-block">
        <i data-lucide="lock" width="14" height="14"></i> Entrar para comprar
      </a>
    <?php else: ?>
      <form method="POST" action="<?= e(store_url($store, 'carrinho/adicionar')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
        <input type="hidden" name="quantity" value="1">
        <button type="submit" class="btn btn-primary btn-sm btn-block">Adicionar ao carrinho</button>
      </form>
    <?php endif; ?>
  </div>
</article>

<section class="sf-hero" <?= !empty($store['banner_path']) ? 'style="background-image:url(\'' . e($store['banner_path']) . '\');"' : '' ?>>
  <div class="sf-hero-overlay">
    <h1><?= e($store['banner_title'] ?: 'Bem-vindo à ' . $store['name']) ?></h1>
    <p><?= e($store['banner_subtitle'] ?: 'Explore nossa seleção exclusiva com entrega segura e atendimento ágil.') ?></p>
    <a href="<?= e(store_url($store, 'catalogo')) ?>" class="btn btn-primary btn-lg" style="background:#FFFFFF; color:var(--store-secondary);">
      <?= e($store['banner_cta_text'] ?: 'Ver catálogo') ?>
    </a>
  </div>
</section>

<?php if (!empty($categories)): ?>
  <section class="sf-section">
    <div class="sf-section-head">
      <h2 style="margin:0;">Categorias</h2>
      <a href="<?= e(store_url($store, 'catalogo')) ?>" class="text-sm font-semibold">Ver catálogo completo &rarr;</a>
    </div>
    <div class="flex flex-wrap gap-3">
      <?php foreach ($categories as $cat): ?>
        <a href="<?= e(store_url($store, 'categoria/' . $cat['slug'])) ?>" class="card" style="padding:14px 20px; display:inline-flex; align-items:center; gap:8px;">
          <strong style="color:var(--gp-navy);"><?= e($cat['name']) ?></strong>
          <span class="badge badge-neutral"><?= (int) $cat['product_count'] ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php if (!empty($featured)): ?>
  <section class="sf-section">
    <div class="sf-section-head">
      <h2 style="margin:0;">Produtos em destaque</h2>
      <a href="<?= e(store_url($store, 'catalogo')) ?>" class="text-sm font-semibold">Ver todos &rarr;</a>
    </div>
    <div class="sf-grid">
      <?php foreach ($featured as $p): require __DIR__ . '/loja_produto_card.php'; endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php if (!empty($onSale)): ?>
  <section class="sf-section">
    <div class="sf-section-head">
      <h2 style="margin:0;">Ofertas e promoções</h2>
      <a href="<?= e(store_url($store, 'catalogo')) ?>?promocao=1" class="text-sm font-semibold">Todas as ofertas &rarr;</a>
    </div>
    <div class="sf-grid">
      <?php foreach ($onSale as $p): require __DIR__ . '/loja_produto_card.php'; endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<section class="sf-section">
  <div class="sf-section-head">
    <h2 style="margin:0;">Novidades na loja</h2>
    <a href="<?= e(store_url($store, 'catalogo')) ?>" class="text-sm font-semibold">Explorar catálogo &rarr;</a>
  </div>
  <?php if (empty($newest)): ?>
    <div class="card empty-state">
      <div class="empty-state-icon"><i data-lucide="store" width="26" height="26"></i></div>
      <h3>Loja em preparação</h3>
      <p class="text-sm">Em breve novos produtos estarão disponíveis aqui.</p>
    </div>
  <?php else: ?>
    <div class="sf-grid">
      <?php foreach ($newest as $p): require __DIR__ . '/loja_produto_card.php'; endforeach; ?>
    </div>
  <?php endif; ?>
</section>

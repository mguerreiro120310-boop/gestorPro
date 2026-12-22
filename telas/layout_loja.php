<?php

use App\Core\Session;

$flashes = Session::pullFlashes();
$primaryColor = $store['primary_color'] ?? '#2563EB';
$secondaryColor = $store['secondary_color'] ?? '#14233B';
$cartCount = (int) ($cartSummary['total_items'] ?? 0);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="<?= e($primaryColor) ?>">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <title><?= e($title ?? $store['name']) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(!empty($store['logo_path']) ? $store['logo_path'] : '/assets/img/icon.svg') ?>">
  <link rel="apple-touch-icon" href="<?= e(!empty($store['logo_path']) ? $store['logo_path'] : '/assets/img/icon-192.png') ?>">
  <link rel="manifest" href="<?= e(store_url($store, 'manifest.webmanifest')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/base.css">
  <link rel="stylesheet" href="/assets/css/storefront.css">
  <style>
    :root {
      --store-primary: <?= e($primaryColor) ?>;
      --store-secondary: <?= e($secondaryColor) ?>;
      --gp-primary: <?= e($primaryColor) ?>;
    }
  </style>
</head>
<body>
  <header class="sf-header">
    <div class="container sf-header-top">
      <a href="<?= e(store_url($store)) ?>" class="sf-logo">
        <?php if (!empty($store['logo_path'])): ?>
          <img src="<?= e($store['logo_path']) ?>" alt="<?= e($store['name']) ?>">
        <?php else: ?>
          <span class="gp-brand-icon" style="background:var(--store-primary);"><i data-lucide="shopping-bag" width="18" height="18"></i></span>
        <?php endif; ?>
        <span><?= e($store['name']) ?></span>
      </a>

      <form method="GET" action="<?= e(store_url($store, 'catalogo')) ?>" class="sf-search" data-no-loading>
        <input type="search" name="q" maxlength="100" value="<?= e($_GET['q'] ?? '') ?>" placeholder="O que você procura hoje?">
        <button type="submit" class="btn btn-secondary btn-sm" style="border-radius:999px;" aria-label="Buscar">
          <i data-lucide="search" width="16" height="16"></i>
        </button>
      </form>

      <?php $loggedCustomer = store_customer((int) $store['id']); ?>
      <div class="flex items-center gap-2">
        <?php if ($loggedCustomer): ?>
          <span class="text-xs text-muted hide-xs">Olá, <strong><?= e(explode(' ', $loggedCustomer['name'])[0]) ?></strong></span>
          <form method="POST" action="<?= e(store_url($store, 'sair')) ?>" style="display:inline;" data-no-loading>
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-secondary btn-sm">Sair</button>
          </form>
          <a href="<?= e(store_url($store, 'carrinho')) ?>" class="sf-cart-btn">
            <i data-lucide="shopping-cart" width="17" height="17"></i>
            <span>Carrinho</span>
            <span class="sf-cart-count"><?= $cartCount ?></span>
          </a>
        <?php else: ?>
          <a href="<?= e(store_url($store, 'entrar')) ?>" class="btn btn-secondary btn-sm">Entrar</a>
          <a href="<?= e(store_url($store, 'criar-conta')) ?>" class="btn btn-primary btn-sm">Criar conta</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="sf-cat-bar">
      <div class="container sf-cat-links">
        <a href="<?= e(store_url($store)) ?>" class="<?= empty($activeCategorySlug) ? 'active' : '' ?>">Início</a>
        <a href="<?= e(store_url($store, 'catalogo')) ?>">Todos os produtos</a>
        <?php foreach ($categories ?? [] as $cat): ?>
          <a href="<?= e(store_url($store, 'categoria/' . $cat['slug'])) ?>" class="<?= ($activeCategorySlug ?? '') === $cat['slug'] ? 'active' : '' ?>">
            <?= e($cat['name']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </header>

  <main class="container" style="min-height:65vh;">
    <?php if ($flashes !== []): ?>
      <div class="mt-3">
        <?php foreach ($flashes as $f): ?>
          <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?= $content ?>
  </main>

  <footer class="sf-footer">
    <div class="container">
      <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:28px; margin-bottom:28px;">
        <div>
          <h4 style="color:#FFF; margin-bottom:8px;"><?= e($store['name']) ?></h4>
          <p class="text-sm" style="color:#94A3B8;"><?= e($store['store_description'] ?: 'Loja oficial com compra segura e entrega para todo o Brasil.') ?></p>
        </div>
        <div>
          <h4 style="color:#FFF; margin-bottom:8px;">Atendimento</h4>
          <?php if (!empty($store['contact_email'])): ?><div class="text-sm" style="color:#CBD5E1; margin-bottom:4px;"><?= e($store['contact_email']) ?></div><?php endif; ?>
          <?php if (!empty($store['contact_phone'])): ?><div class="text-sm" style="color:#CBD5E1; margin-bottom:4px;"><?= e($store['contact_phone']) ?></div><?php endif; ?>
          <?php if (!empty($store['address'])): ?><div class="text-xs" style="color:#94A3B8;"><?= e($store['address']) ?></div><?php endif; ?>
        </div>
        <div>
          <h4 style="color:#FFF; margin-bottom:8px;">Links rápidos</h4>
          <a href="<?= e(store_url($store, 'catalogo')) ?>" style="display:block; color:#94A3B8; font-size:0.88rem; margin-bottom:6px;">Catálogo completo</a>
          <a href="<?= e(store_url($store, 'carrinho')) ?>" style="display:block; color:#94A3B8; font-size:0.88rem; margin-bottom:6px;">Meu carrinho</a>
          <button type="button" class="btn btn-soft btn-sm mt-2 pwa-install-btn" data-pwa-install hidden>
            <i data-lucide="smartphone" width="15" height="15"></i> Instalar app da loja
          </button>
          <?php if (!empty($store['instagram'])): ?><div class="text-sm mt-2" style="color:#CBD5E1;">Instagram: <?= e($store['instagram']) ?></div><?php endif; ?>
        </div>
      </div>
      <div style="border-top:1px solid rgba(255,255,255,0.12); padding-top:16px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; font-size:0.8rem; color:#94A3B8;">
        <span>© <?= date('Y') ?> <?= e($store['name']) ?>. Todos os direitos reservados.</span>
        <span>Tecnologia <a href="/" style="color:#93C5FD;">GestorPro</a></span>
      </div>
    </div>
  </footer>

  <script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
  <script src="/assets/js/app.js"></script>
</body>
</html>

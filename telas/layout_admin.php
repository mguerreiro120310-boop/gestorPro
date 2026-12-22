<?php

use App\Core\Session;
use App\Core\TenantContext;
use App\Repositories\StoreRepository;

$flashes = Session::pullFlashes();
$activeStore = $store ?? TenantContext::store();
$authUser = TenantContext::user();
$userStores = $authUser ? (new StoreRepository())->findUserStores((int) $authUser['id']) : [];
$publicStoreLink = $activeStore ? store_url($activeStore) : '/';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#14233B">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <title><?= e($title ?? 'Painel — GestorPro') ?></title>
  <link rel="icon" type="image/svg+xml" href="/assets/img/icon.svg">
  <link rel="apple-touch-icon" href="/assets/img/icon-192.png">
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/base.css">
  <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
  <div class="adm-overlay" data-adm-overlay></div>
  <div class="adm-layout">
    <aside class="adm-sidebar" data-adm-sidebar>
      <div class="adm-sidebar-head">
        <a href="/painel" class="gp-brand">
          <span class="gp-brand-icon"><i data-lucide="layers" width="18" height="18"></i></span>
          <span>GestorPro</span>
        </a>
        <button type="button" class="adm-menu-btn" data-adm-toggle aria-label="Fechar menu" style="color:#FFF; border-color:rgba(255,255,255,0.2);">
          <i data-lucide="x" width="18" height="18"></i>
        </button>
      </div>

      <?php if ($activeStore): ?>
        <div class="adm-store-pill">
          <small>Minha loja ativa</small>
          <strong><?= e($activeStore['name']) ?></strong>
          <?php if (count($userStores) > 1): ?>
            <form method="POST" action="/painel/trocar-loja" class="mt-2" data-no-loading>
              <?= csrf_field() ?>
              <select name="store_id" onchange="this.form.submit()" class="form-select" style="padding:5px 8px; font-size:0.78rem; background:#1E293B; color:#FFF; border-color:#334155;">
                <?php foreach ($userStores as $us): ?>
                  <option value="<?= (int) $us['id'] ?>" <?= (int) $us['id'] === (int) $activeStore['id'] ? 'selected' : '' ?>>
                    <?= e($us['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </form>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <nav class="adm-nav">
        <div class="adm-nav-section">Comece aqui</div>
        <a href="/painel" class="<?= is_active_route('/painel') ?>"><i data-lucide="layout-dashboard"></i> Visão geral</a>
        <a href="/painel/inicio-rapido" class="<?= is_active_route('/painel/inicio-rapido') ?>"><i data-lucide="compass"></i> Guia passo a passo</a>

        <div class="adm-nav-section">Catálogo & Estoque</div>
        <a href="/painel/produtos" class="<?= is_active_route('/painel/produtos') ?>"><i data-lucide="package"></i> Produtos</a>
        <a href="/painel/categorias" class="<?= is_active_route('/painel/categorias') ?>"><i data-lucide="tags"></i> Categorias</a>
        <a href="/painel/estoque" class="<?= is_active_route('/painel/estoque') ?>"><i data-lucide="boxes"></i> Estoque</a>

        <div class="adm-nav-section">Vendas & Clientes</div>
        <a href="/painel/pedidos" class="<?= is_active_route('/painel/pedidos') ?>"><i data-lucide="shopping-bag"></i> Pedidos</a>
        <a href="/painel/clientes" class="<?= is_active_route('/painel/clientes') ?>"><i data-lucide="users"></i> Clientes</a>
        <a href="/painel/cupons" class="<?= is_active_route('/painel/cupons') ?>"><i data-lucide="ticket-percent"></i> Cupons</a>
        <a href="/painel/relatorios" class="<?= is_active_route('/painel/relatorios') ?>"><i data-lucide="bar-chart-3"></i> Relatórios</a>

        <div class="adm-nav-section">Sua Loja & Conta</div>
        <a href="/painel/aparencia" class="<?= is_active_route('/painel/aparencia') ?>"><i data-lucide="palette"></i> Aparência da loja</a>
        <a href="/painel/dominios" class="<?= is_active_route('/painel/dominios') ?>"><i data-lucide="globe"></i> Domínios</a>
        <a href="/painel/configuracoes" class="<?= is_active_route('/painel/configuracoes') ?>"><i data-lucide="settings"></i> Configurações</a>
        <a href="/painel/assinatura" class="<?= is_active_route('/painel/assinatura') ?>"><i data-lucide="credit-card"></i> Assinatura</a>
        <a href="/painel/perfil" class="<?= is_active_route('/painel/perfil') ?>"><i data-lucide="user-circle"></i> Meu perfil</a>

        <?php if (!empty($authUser['is_platform_admin'])): ?>
          <div class="adm-nav-section">Plataforma SaaS</div>
          <a href="/painel/plataforma/planos" class="<?= is_active_route('/painel/plataforma') ?>"><i data-lucide="sliders-horizontal"></i> Gerenciar planos</a>
        <?php endif; ?>
      </nav>

      <div style="padding:12px 14px; border-top:1px solid rgba(255,255,255,0.08); display:grid; gap:8px;">
        <button type="button" class="btn btn-primary btn-sm btn-block pwa-install-btn" data-pwa-install hidden>
          <i data-lucide="smartphone" width="15" height="15"></i> Instalar aplicativo
        </button>
        <form method="POST" action="/logout" data-no-loading>
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-block" style="background:rgba(255,255,255,0.08); color:#E2E8F0;">
            <i data-lucide="log-out" width="16" height="16"></i> Sair da conta
          </button>
        </form>
      </div>
    </aside>

    <div class="adm-main">
      <header class="adm-topbar">
        <div class="adm-topbar-left">
          <button type="button" class="adm-menu-btn" data-adm-toggle aria-label="Abrir menu">
            <i data-lucide="menu" width="20" height="20"></i>
          </button>
          <h1 class="adm-topbar-title"><?= e($pageTitle ?? 'Painel') ?></h1>
        </div>

        <div class="adm-topbar-right">
          <a href="/painel/produtos/novo" class="btn btn-soft btn-sm">
            <i data-lucide="plus" width="15" height="15"></i> <span class="hide-xs">Novo produto</span>
          </a>
          <a href="<?= e($publicStoreLink) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">
            <i data-lucide="external-link" width="15" height="15"></i> Ver minha loja
          </a>
        </div>
      </header>

      <div class="adm-content">
        <?php foreach ($flashes as $f): ?>
          <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>

        <?= $content ?>
      </div>
    </div>
  </div>

  <script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <script src="/assets/js/app.js"></script>
</body>
</html>

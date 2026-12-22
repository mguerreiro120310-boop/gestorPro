<?php

use App\Core\Session;

$flashes = Session::pullFlashes();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#2563EB">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <title><?= e($title ?? 'GestorPro') ?></title>
  <link rel="icon" type="image/svg+xml" href="/assets/img/icon.svg">
  <link rel="apple-touch-icon" href="/assets/img/icon-192.png">
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/base.css">
  <link rel="stylesheet" href="/assets/css/landing.css">
</head>
<body>
  <header class="lp-header">
    <div class="container lp-nav">
      <a href="/" class="gp-brand">
        <span class="gp-brand-icon"><i data-lucide="layers" width="20" height="20"></i></span>
        <span>GestorPro</span>
      </a>

      <nav class="lp-links" data-lp-links>
        <a href="/#funcionalidades">Funcionalidades</a>
        <a href="/#como-funciona">Como funciona</a>
        <a href="/#planos">Planos</a>
        <a href="/#sobre">Sobre</a>
        <a href="/#faq">Dúvidas</a>
      </nav>

      <div class="lp-actions">
        <button type="button" class="btn btn-soft btn-sm pwa-install-btn" data-pwa-install hidden>
          <i data-lucide="download" width="15" height="15"></i> Instalar app
        </button>
        <?php if (Session::get('user_id')): ?>
          <a href="/painel" class="btn btn-primary btn-sm">Ir para o painel</a>
        <?php else: ?>
          <a href="/login" class="btn btn-secondary btn-sm">Entrar</a>
          <a href="/cadastro" class="btn btn-primary btn-sm">Criar minha loja</a>
        <?php endif; ?>
        <button type="button" class="lp-mobile-toggle" data-lp-toggle aria-label="Abrir menu">
          <i data-lucide="menu" width="20" height="20"></i>
        </button>
      </div>
    </div>
  </header>

  <?php if ($flashes !== []): ?>
    <div class="container mt-3">
      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <main><?= $content ?></main>

  <footer class="lp-footer">
    <div class="container">
      <div class="lp-footer-grid">
        <div>
          <a href="/" class="gp-brand" style="color:#FFFFFF; margin-bottom:12px;">
            <span class="gp-brand-icon"><i data-lucide="layers" width="20" height="20"></i></span>
            <span>GestorPro</span>
          </a>
          <p class="text-sm" style="color:#94A3B8; max-width:300px; margin-top:8px;">
            Gestão inteligente para pequenos negócios. Crie, personalize e administre sua loja virtual profissional sem programar.
          </p>
        </div>
        <div>
          <h4>Plataforma</h4>
          <a href="/#funcionalidades">Funcionalidades</a>
          <a href="/#como-funciona">Como funciona</a>
          <a href="/#planos">Planos e preços</a>
          <a href="/cadastro">Criar conta grátis</a>
        </div>
        <div>
          <h4>Institucional</h4>
          <a href="/#sobre">Sobre o GestorPro</a>
          <a href="/termos">Termos de uso</a>
          <a href="/privacidade">Política de privacidade</a>
          <a href="mailto:contato@gestorpro.com.br">contato@gestorpro.com.br</a>
        </div>
        <div>
          <h4>Comunidade</h4>
          <a href="/#contato">Instagram @gestorpro</a>
          <a href="/#contato">LinkedIn GestorPro</a>
          <a href="/#contato">YouTube Tutoriais</a>
          <a href="/login">Área do lojista</a>
        </div>
      </div>
      <div class="lp-footer-bottom">
        <span>© <?= date('Y') ?> GestorPro Tecnologia Ltda. Todos os direitos reservados.</span>
        <span>Gestão inteligente para pequenos negócios.</span>
      </div>
    </div>
  </footer>

  <script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
  <script src="/assets/js/app.js"></script>
</body>
</html>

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
  <title><?= e($title ?? 'GestorPro') ?></title>
  <link rel="icon" type="image/svg+xml" href="/assets/img/icon.svg">
  <link rel="apple-touch-icon" href="/assets/img/icon-192.png">
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/base.css">
</head>
<body>
  <div class="auth-page">
    <div style="width:100%; max-width:<?= !empty($wideAuth) ? '560px' : '460px' ?>;">
      <div style="text-align:center; margin-bottom:22px;">
        <a href="/" class="gp-brand" style="justify-content:center; font-size:1.35rem;">
          <span class="gp-brand-icon"><i data-lucide="layers" width="20" height="20"></i></span>
          <span>GestorPro</span>
        </a>
        <p class="text-sm text-muted" style="margin-top:6px; margin-bottom:0;">Gestão inteligente para pequenos negócios.</p>
      </div>

      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
      <?php endforeach; ?>

      <?= $content ?>
    </div>
  </div>

  <script src="https://unpkg.com/lucide@0.469.0/dist/umd/lucide.min.js"></script>
  <script src="/assets/js/app.js"></script>
</body>
</html>

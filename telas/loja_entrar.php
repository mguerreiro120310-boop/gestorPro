<section class="sf-section" style="max-width:460px; margin:36px auto;">
  <div class="card" style="padding:28px;">
    <h1 style="font-size:1.5rem; margin-bottom:6px;">Entrar na sua conta</h1>
    <p class="text-sm text-muted mb-4">Faça login para adicionar produtos ao carrinho e finalizar suas compras em <strong><?= e($store['name']) ?></strong>.</p>

    <form method="POST" action="<?= e(store_url($store, 'entrar')) ?>">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">E-mail *</label>
        <input type="email" name="email" class="form-control" maxlength="150" placeholder="voce@exemplo.com.br" required autofocus>
      </div>
      <div class="form-group">
        <label class="form-label">Senha *</label>
        <div class="pw-wrap">
          <input type="password" name="password" class="form-control" minlength="8" maxlength="72" placeholder="••••••••" required>
          <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar senha"><i data-lucide="eye" width="17" height="17"></i></button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-lg btn-block">Entrar para comprar</button>
    </form>

    <p class="text-sm text-muted mt-4" style="text-align:center; margin-bottom:0;">
      Ainda não tem conta nesta loja? <a href="<?= e(store_url($store, 'criar-conta')) ?>" class="font-semibold">Criar conta grátis</a>
    </p>
  </div>
</section>

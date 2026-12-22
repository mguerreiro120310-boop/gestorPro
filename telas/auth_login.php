<div class="auth-card">
  <h2 style="font-size:1.4rem; margin-bottom:6px;">Entrar no painel</h2>
  <p class="text-sm text-muted mb-4">Acesse sua conta para gerenciar produtos, estoque, pedidos e sua loja virtual.</p>

  <form method="POST" action="/login">
    <?= csrf_field() ?>
    <div class="form-group">
      <label class="form-label" for="email">E-mail</label>
      <input type="email" id="email" name="email" class="form-control" maxlength="150" placeholder="voce@suaempresa.com.br" autocomplete="email" required autofocus>
    </div>

    <div class="form-group">
      <div class="flex items-center justify-between" style="margin-bottom:6px;">
        <label class="form-label" for="password" style="margin:0;">Senha</label>
        <a href="/esqueci-senha" class="text-xs font-semibold">Esqueci minha senha</a>
      </div>
      <div class="pw-wrap">
        <input type="password" id="password" name="password" class="form-control" minlength="8" maxlength="72" placeholder="••••••••" autocomplete="current-password" required>
        <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar senha"><i data-lucide="eye" width="17" height="17"></i></button>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block btn-lg">Entrar no meu painel</button>
  </form>

  <p class="text-sm text-muted mt-4" style="text-align:center; margin-bottom:0;">
    Primeira vez no GestorPro? <a href="/cadastro" class="font-semibold">Criar minha loja grátis</a>
  </p>
</div>

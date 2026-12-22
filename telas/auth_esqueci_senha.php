<div class="auth-card">
  <h2 style="font-size:1.35rem; margin-bottom:6px;">Recuperar senha</h2>
  <p class="text-sm text-muted mb-4">Informe seu e-mail cadastrado e enviaremos um link seguro para você criar uma nova senha.</p>

  <form method="POST" action="/esqueci-senha">
    <?= csrf_field() ?>
    <div class="form-group">
      <label class="form-label" for="email">E-mail da conta</label>
      <input type="email" id="email" name="email" class="form-control" maxlength="150" placeholder="voce@suaempresa.com.br" required autofocus>
    </div>
    <button type="submit" class="btn btn-primary btn-block btn-lg">Enviar link de recuperação</button>
  </form>

  <p class="text-sm text-muted mt-4" style="text-align:center; margin-bottom:0;">
    Lembrou sua senha? <a href="/login" class="font-semibold">Voltar ao login</a>
  </p>
</div>

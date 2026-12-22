<div class="auth-card">
  <h2 style="font-size:1.35rem; margin-bottom:6px;">Definir nova senha</h2>
  <p class="text-sm text-muted mb-4">Escolha uma senha segura entre 8 e 72 caracteres.</p>

  <form method="POST" action="/redefinir-senha">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token ?? '') ?>">
    <div class="form-group">
      <label class="form-label" for="password">Nova senha</label>
      <div class="pw-wrap">
        <input type="password" id="password" name="password" class="form-control" minlength="8" maxlength="72" data-pw-strength="resetPwMeter" required>
        <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar senha"><i data-lucide="eye" width="17" height="17"></i></button>
      </div>
      <div id="resetPwMeter">
        <div class="pw-meter"><div class="pw-meter-fill"></div></div>
        <span class="pw-meter-text">Mínimo 8 caracteres.</span>
      </div>
    </div>
    <div class="form-group">
      <label class="form-label" for="password_confirm">Confirmar nova senha</label>
      <div class="pw-wrap">
        <input type="password" id="password_confirm" name="password_confirm" class="form-control" minlength="8" maxlength="72" required>
        <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar senha"><i data-lucide="eye" width="17" height="17"></i></button>
      </div>
    </div>
    <button type="submit" class="btn btn-primary btn-block btn-lg">Salvar nova senha</button>
  </form>
</div>

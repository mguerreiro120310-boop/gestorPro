<div class="two-col-equal">
  <div class="card">
    <h3 class="card-title mb-3">Meus dados pessoais</h3>
    <form method="POST" action="/painel/perfil">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Nome completo *</label>
        <input type="text" name="full_name" class="form-control" minlength="3" maxlength="120" data-counter value="<?= e($user['full_name']) ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label">E-mail de acesso</label>
        <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
        <span class="form-hint">
          <?= !empty($user['email_verified_at']) ? 'E-mail verificado em ' . format_date_br((string) $user['email_verified_at']) : 'Aguardando confirmação de e-mail.' ?>
        </span>
      </div>
      <div class="form-group">
        <label class="form-label">Telefone / Celular</label>
        <input type="tel" name="phone" class="form-control" inputmode="numeric" maxlength="15" data-mask="phone" value="<?= e($user['phone'] ?? '') ?>" placeholder="(11) 99999-0000">
      </div>
      <button type="submit" class="btn btn-primary">Salvar alterações do perfil</button>
    </form>
  </div>

  <div class="card">
    <h3 class="card-title mb-3">Alterar senha de acesso</h3>
    <form method="POST" action="/painel/perfil/senha">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Senha atual *</label>
        <div class="pw-wrap">
          <input type="password" name="current_password" class="form-control" maxlength="72" required>
          <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar senha"><i data-lucide="eye" width="17" height="17"></i></button>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Nova senha (8 a 72 caracteres) *</label>
        <div class="pw-wrap">
          <input type="password" name="new_password" class="form-control" minlength="8" maxlength="72" data-pw-strength="profilePwMeter" required>
          <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar senha"><i data-lucide="eye" width="17" height="17"></i></button>
        </div>
        <div id="profilePwMeter">
          <div class="pw-meter"><div class="pw-meter-fill"></div></div>
          <span class="pw-meter-text">Use entre 8 e 72 caracteres.</span>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Confirmar nova senha *</label>
        <div class="pw-wrap">
          <input type="password" name="confirm_password" class="form-control" minlength="8" maxlength="72" required>
          <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar senha"><i data-lucide="eye" width="17" height="17"></i></button>
        </div>
      </div>
      <button type="submit" class="btn btn-secondary">Atualizar minha senha</button>
    </form>
  </div>
</div>

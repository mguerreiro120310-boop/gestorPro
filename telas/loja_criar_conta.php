<section class="sf-section" style="max-width:500px; margin:36px auto;">
  <div class="card" style="padding:28px;">
    <h1 style="font-size:1.5rem; margin-bottom:6px;">Criar conta de cliente</h1>
    <p class="text-sm text-muted mb-4">Cadastre-se rapidamente para comprar em <strong><?= e($store['name']) ?></strong>.</p>

    <form method="POST" action="<?= e(store_url($store, 'criar-conta')) ?>">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Nome completo *</label>
        <input type="text" name="name" class="form-control" minlength="3" maxlength="120" data-counter placeholder="Seu nome completo" required>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">E-mail *</label>
          <input type="email" name="email" class="form-control" maxlength="150" placeholder="voce@exemplo.com.br" required>
        </div>
        <div class="form-group">
          <label class="form-label">Celular / WhatsApp</label>
          <input type="tel" name="phone" class="form-control" inputmode="numeric" maxlength="15" data-mask="phone" placeholder="(11) 99999-0000">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Senha (8 a 72 caracteres) *</label>
          <div class="pw-wrap">
            <input type="password" name="password" class="form-control" minlength="8" maxlength="72" data-pw-strength="custPwMeter" required>
            <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar senha"><i data-lucide="eye" width="17" height="17"></i></button>
          </div>
          <div id="custPwMeter">
            <div class="pw-meter"><div class="pw-meter-fill"></div></div>
            <span class="pw-meter-text">Mínimo 8 caracteres.</span>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirmar senha *</label>
          <div class="pw-wrap">
            <input type="password" name="password_confirm" class="form-control" minlength="8" maxlength="72" required>
            <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar senha"><i data-lucide="eye" width="17" height="17"></i></button>
          </div>
        </div>
      </div>
      <button type="submit" class="btn btn-primary btn-lg btn-block">Criar minha conta</button>
    </form>

    <p class="text-sm text-muted mt-4" style="text-align:center; margin-bottom:0;">
      Já tem conta? <a href="<?= e(store_url($store, 'entrar')) ?>" class="font-semibold">Fazer login</a>
    </p>
  </div>
</section>

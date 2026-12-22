<?php $wideAuth = true; ?>
<div class="auth-card auth-card-wide">
  <h2 style="font-size:1.45rem; margin-bottom:6px;">Crie sua loja virtual gratuita</h2>
  <p class="text-sm text-muted mb-4">Preencha os dados abaixo. Criaremos sua loja, subdomínio e painel prontos para uso sem precisar programar.</p>

  <form method="POST" action="/cadastro">
    <?= csrf_field() ?>
    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="full_name">Seu nome completo *</label>
        <input type="text" id="full_name" name="full_name" class="form-control" minlength="3" maxlength="120" data-counter placeholder="Ex.: João da Silva" autocomplete="name" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="phone">Celular / WhatsApp</label>
        <input type="tel" id="phone" name="phone" class="form-control" inputmode="numeric" maxlength="15" data-mask="phone" placeholder="(11) 99999-0000" autocomplete="tel">
        <span class="form-hint">Somente números com DDD (10 ou 11 dígitos).</span>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="company_name">Nome da empresa / negócio *</label>
        <input type="text" id="company_name" name="company_name" class="form-control" minlength="2" maxlength="100" data-counter placeholder="Ex.: Silva Comércio" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="store_name">Nome público da sua loja *</label>
        <input type="text" id="store_name" name="store_name" class="form-control" minlength="2" maxlength="100" data-counter placeholder="Ex.: Loja do João" required>
        <span class="form-hint">Gera seu endereço inicial .<?= e(config('base_domain')) ?></span>
      </div>
    </div>

    <div class="form-group">
      <label class="form-label" for="email">Seu melhor e-mail *</label>
      <input type="email" id="email" name="email" class="form-control" maxlength="150" placeholder="contato@minhaloja.com.br" autocomplete="email" required>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label class="form-label" for="password">Crie uma senha (8 a 72 caracteres) *</label>
        <div class="pw-wrap">
          <input type="password" id="password" name="password" class="form-control" minlength="8" maxlength="72" data-pw-strength="regPwMeter" autocomplete="new-password" required>
          <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar senha"><i data-lucide="eye" width="17" height="17"></i></button>
        </div>
        <div id="regPwMeter">
          <div class="pw-meter"><div class="pw-meter-fill"></div></div>
          <span class="pw-meter-text">Use de 8 a 72 caracteres (misture letras e números).</span>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label" for="password_confirm">Repita a senha *</label>
        <div class="pw-wrap">
          <input type="password" id="password_confirm" name="password_confirm" class="form-control" minlength="8" maxlength="72" autocomplete="new-password" required>
          <button type="button" class="pw-toggle" data-pw-toggle aria-label="Mostrar senha"><i data-lucide="eye" width="17" height="17"></i></button>
        </div>
      </div>
    </div>

    <button type="submit" class="btn btn-primary btn-block btn-lg">Criar conta e abrir minha loja</button>
  </form>

  <p class="text-xs text-muted mt-3" style="text-align:center;">
    Ao cadastrar-se, você concorda com nossos <a href="/termos">Termos de Uso</a> e <a href="/privacidade">Política de Privacidade</a>.
  </p>
  <p class="text-sm text-muted mt-3" style="text-align:center; margin-bottom:0;">
    Já possui conta? <a href="/login" class="font-semibold">Fazer login</a>
  </p>
</div>

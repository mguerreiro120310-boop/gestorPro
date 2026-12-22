<div class="auth-card" style="text-align:center;">
  <?php if (!empty($verified)): ?>
    <div class="empty-state-icon" style="background:var(--gp-success-bg); color:var(--gp-success);">
      <i data-lucide="mail-check" width="28" height="28"></i>
    </div>
    <h2>E-mail confirmado!</h2>
    <p class="text-sm text-muted">Sua conta foi verificada com sucesso. Agora você pode gerenciar sua loja com tranquilidade.</p>
    <a href="/painel" class="btn btn-primary btn-block mt-3">Acessar meu painel</a>
  <?php else: ?>
    <div class="empty-state-icon" style="background:var(--gp-danger-bg); color:var(--gp-danger);">
      <i data-lucide="mail-x" width="28" height="28"></i>
    </div>
    <h2>Link inválido ou já utilizado</h2>
    <p class="text-sm text-muted">Não foi possível confirmar o e-mail com este token. Caso já tenha confirmado antes, basta entrar normalmente.</p>
    <a href="/login" class="btn btn-secondary btn-block mt-3">Ir para o login</a>
  <?php endif; ?>
</div>

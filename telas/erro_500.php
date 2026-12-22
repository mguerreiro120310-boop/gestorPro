<section class="lp-section">
  <div class="container" style="max-width:640px; text-align:center;">
    <div class="card" style="padding:40px 28px;">
      <div class="empty-state-icon" style="background:var(--gp-danger-bg); color:var(--gp-danger);"><i data-lucide="alert-triangle" width="28" height="28"></i></div>
      <h1>Ops! Algo deu errado</h1>
      <p class="text-muted">Ocorreu um erro interno ao processar sua solicitação. Nossa equipe já registrou o ocorrido nos logs.</p>
      <?php if (!empty($debugMessage)): ?>
        <div class="code-box mt-3" style="text-align:left;"><?= e($debugMessage) ?></div>
      <?php endif; ?>
      <a href="/" class="btn btn-primary mt-4">Voltar ao início</a>
    </div>
  </div>
</section>

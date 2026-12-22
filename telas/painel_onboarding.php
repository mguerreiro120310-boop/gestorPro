<div class="card mb-4" style="background:linear-gradient(135deg, #14233B 0%, #1E3A8A 100%); color:#FFF;">
  <div class="flex items-center justify-between flex-wrap gap-3">
    <div>
      <span class="badge" style="background:rgba(255,255,255,0.16); color:#FFF;">Assistente de configuração</span>
      <h2 style="color:#FFF; margin-top:10px;">Vamos colocar a loja <?= e($store['name']) ?> no ar!</h2>
      <p style="color:#CBD5E1; margin-bottom:0;">Siga os passos abaixo para cadastrar seu primeiro produto e publicar sua loja sem precisar de ajuda técnica.</p>
    </div>
    <form method="POST" action="/painel/inicio-rapido/concluir">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-primary" style="background:#FFF; color:#14233B;">Concluir assistente e ir ao Dashboard</button>
    </form>
  </div>
</div>

<div class="card mb-4">
  <h3 class="card-title mb-3">Checklist de lançamento</h3>
  <div style="display:grid; gap:12px;">
    <?php foreach ($checklist as $step): ?>
      <div class="flex items-center justify-between flex-wrap gap-3" style="padding:14px 16px; border:1px solid var(--gp-border); border-radius:10px; background:<?= $step['done'] ? '#F0FDF4' : '#FFF' ?>;">
        <div class="flex items-center gap-3">
          <span class="badge <?= $step['done'] ? 'badge-success' : 'badge-neutral' ?>">
            <?= $step['done'] ? 'Concluído' : 'Pendente' ?>
          </span>
          <div>
            <strong><?= e($step['title']) ?></strong>
            <div class="text-xs text-muted"><?= e($step['desc']) ?></div>
          </div>
        </div>
        <a href="<?= e($step['url']) ?>" class="btn <?= $step['done'] ? 'btn-secondary' : 'btn-primary' ?> btn-sm"><?= e($step['cta']) ?></a>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <h3 class="card-title mb-2">Endereço atual da sua loja</h3>
  <p class="text-sm text-muted">Você já pode testar e divulgar sua vitrine imediatamente:</p>
  <div class="flex items-center flex-wrap gap-3">
    <a href="<?= e(store_url($store)) ?>" target="_blank" class="btn btn-primary btn-sm">
      <i data-lucide="external-link" width="15" height="15"></i> Abrir vitrine pública
    </a>
    <?php if (!empty($store['primary_domain'])): ?>
      <span class="badge badge-primary">Subdomínio: <?= e($store['primary_domain']) ?></span>
    <?php endif; ?>
    <a href="/painel/dominios" class="text-sm font-semibold">Configurar domínio próprio &rarr;</a>
  </div>
</div>

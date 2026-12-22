<?php if (!empty($pendingSubscription)): ?>
  <div class="alert alert-info" style="justify-content:space-between; align-items:center; flex-wrap:wrap;">
    <div>
      <strong>Upgrade solicitado para o plano <?= e($pendingSubscription['plan_name']) ?> (<?= money($pendingSubscription['amount']) ?>) — Aguardando pagamento.</strong><br>
      <span class="text-xs">Seus limites atuais permanecem ativos e serão atualizados automaticamente assim que o pagamento for confirmado pelo provedor.</span>
    </div>
    <?php if (!empty($pendingSubscription['payment_url'])): ?>
      <a href="<?= e($pendingSubscription['payment_url']) ?>" target="_blank" rel="noopener" class="btn btn-primary btn-sm">Concluir pagamento</a>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="card mb-4">
  <div class="flex items-center justify-between flex-wrap gap-3">
    <div>
      <span class="badge badge-primary">Plano em vigor</span>
      <h2 class="mt-2" style="margin-bottom:4px;"><?= e($activePlan['plan_name']) ?></h2>
      <p class="text-sm text-muted" style="margin:0;">
        Produtos utilizados: <strong><?= (int) $usage['products'] ?> / <?= number_format((int) $activePlan['max_products'], 0, ',', '.') ?></strong> •
        Lojas: <strong><?= (int) $usage['stores'] ?> / <?= (int) $activePlan['max_stores'] ?></strong> •
        Domínio próprio: <strong><?= !empty($activePlan['custom_domain_allowed']) ? 'Liberado' : 'Disponível no Profissional' ?></strong>
      </p>
    </div>
    <span class="badge badge-success">Ativo</span>
  </div>
</div>

<div class="lp-plans mb-4" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:18px;">
  <?php foreach ($plans as $plan): $isCurrent = ($activePlan['plan_slug'] ?? '') === $plan['slug']; ?>
    <div class="card" style="<?= $isCurrent ? 'border:2px solid var(--gp-primary);' : '' ?> display:flex; flex-direction:column;">
      <div class="flex items-center justify-between">
        <h3 style="margin:0;"><?= e($plan['name']) ?></h3>
        <?php if ($isCurrent): ?><span class="badge badge-primary">Atual</span><?php endif; ?>
      </div>
      <p class="text-xs text-muted mt-2"><?= e($plan['description']) ?></p>
      <div style="font-size:1.75rem; font-weight:800; color:var(--gp-navy); margin:8px 0;">
        <?= (float) $plan['price_monthly'] <= 0 ? 'Grátis' : money($plan['price_monthly']) . '<span class="text-xs text-muted">/mês</span>' ?>
      </div>
      <ul style="list-style:none; padding:0; margin:12px 0 20px; flex:1; font-size:0.86rem; display:grid; gap:6px;">
        <?php foreach ($plan['features'] as $f): ?>
          <li>&#10003; <?= e($f) ?></li>
        <?php endforeach; ?>
      </ul>
      <form method="POST" action="/painel/assinatura/alterar">
        <?= csrf_field() ?>
        <input type="hidden" name="plan_id" value="<?= (int) $plan['id'] ?>">
        <input type="hidden" name="billing_cycle" value="monthly">
        <button type="submit" class="btn <?= $isCurrent ? 'btn-secondary' : 'btn-primary' ?> btn-block" <?= $isCurrent ? 'disabled' : '' ?>>
          <?= $isCurrent ? 'Plano ativo' : ((float) $plan['price_monthly'] > 0 ? 'Solicitar upgrade — ' . e($plan['name']) : 'Mudar para Gratuito') ?>
        </button>
      </form>
    </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <h3 class="card-title mb-3">Histórico de assinaturas</h3>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Plano</th><th>Ciclo</th><th>Valor</th><th>Status</th><th>Início</th><th>Renovação</th></tr></thead>
      <tbody>
        <?php foreach ($history as $h): ?>
          <?php
            $subMeta = match ($h['status']) {
              'active' => ['Ativa', 'badge-success'],
              'trialing' => ['Em avaliação', 'badge-primary'],
              'pending_payment' => ['Aguardando pagamento', 'badge-warning'],
              'past_due' => ['Pagamento pendente', 'badge-danger'],
              default => ['Encerrada', 'badge-neutral'],
            };
          ?>
          <tr>
            <td class="font-semibold"><?= e($h['plan_name']) ?></td>
            <td class="text-xs"><?= $h['billing_cycle'] === 'yearly' ? 'Anual' : 'Mensal' ?></td>
            <td><?= money($h['amount']) ?></td>
            <td><span class="badge <?= $subMeta[1] ?>"><?= $subMeta[0] ?></span></td>
            <td class="text-xs text-muted"><?= format_date_br((string) $h['current_period_start'], false) ?></td>
            <td class="text-xs text-muted"><?= format_date_br((string) $h['current_period_end'], false) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

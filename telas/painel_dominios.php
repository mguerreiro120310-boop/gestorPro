<div class="ux-guide-banner mb-4">
  <div class="ux-guide-icon"><i data-lucide="globe" width="20" height="20"></i></div>
  <div class="text-sm">
    <strong>Endereço da sua loja na internet:</strong> Você já possui um endereço gratuito funcionando. Caso tenha comprado um domínio próprio (como <code>www.sualoja.com.br</code> no Registro.br), adicione-o abaixo em 3 passos simples.
  </div>
</div>

<div class="card mb-4">
  <div class="flex items-center justify-between flex-wrap gap-3">
    <div>
      <h3 class="card-title">Endereços conectados à loja <?= e($store['name']) ?></h3>
      <p class="text-sm text-muted" style="margin:4px 0 0;">
        Acesso direto atual: <a href="<?= e(store_url($store)) ?>" target="_blank" class="font-semibold"><?= e(store_url($store)) ?></a>
      </p>
    </div>
  </div>

  <div class="table-wrap mt-3">
    <table class="table">
      <thead>
        <tr><th>Domínio</th><th>Tipo</th><th>Propriedade TXT</th><th>DNS</th><th>Certificado HTTPS</th><th>Status</th><th style="text-align:right;">Ações</th></tr>
      </thead>
      <tbody>
        <?php foreach ($domains as $d): ?>
          <tr>
            <td>
              <strong><?= e($d['domain']) ?></strong>
              <?php if (!empty($d['is_primary'])): ?><span class="badge badge-primary" style="margin-left:6px;">Principal</span><?php endif; ?>
              <?php if (!empty($d['last_check_message'])): ?>
                <div class="text-xs text-muted mt-1"><?= e($d['last_check_message']) ?></div>
              <?php endif; ?>
            </td>
            <td class="text-xs"><?= $d['type'] === 'subdomain' ? 'Subdomínio GestorPro' : 'Domínio próprio' ?></td>
            <td><span class="badge <?= !empty($d['txt_verified']) ? 'badge-success' : 'badge-warning' ?>"><?= !empty($d['txt_verified']) ? 'Confirmado' : 'Pendente' ?></span></td>
            <td><span class="badge <?= !empty($d['dns_pointed']) ? 'badge-success' : 'badge-warning' ?>"><?= !empty($d['dns_pointed']) ? 'Apontado' : 'Pendente' ?></span></td>
            <td>
              <?php
                $sslMeta = match ($d['ssl_status']) {
                  'active' => ['Ativo (HTTPS)', 'badge-success'],
                  'issuing' => ['Emitindo no proxy', 'badge-info'],
                  'failed' => ['Falhou', 'badge-danger'],
                  default => ['Aguardando DNS', 'badge-neutral'],
                };
              ?>
              <span class="badge <?= $sslMeta[1] ?>"><?= $sslMeta[0] ?></span>
            </td>
            <td>
              <span class="badge <?= $d['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>">
                <?= $d['status'] === 'active' ? 'Ativo' : 'Em configuração' ?>
              </span>
            </td>
            <td style="text-align:right; white-space:nowrap;">
              <?php if ($d['type'] === 'custom'): ?>
                <form method="POST" action="/painel/dominios/<?= (int) $d['id'] ?>/verificar" style="display:inline;">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-soft btn-sm">Verificar DNS e SSL</button>
                </form>
              <?php endif; ?>
              <?php if ($d['status'] === 'active' && empty($d['is_primary'])): ?>
                <form method="POST" action="/painel/dominios/<?= (int) $d['id'] ?>/principal" style="display:inline;">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-secondary btn-sm">Definir principal</button>
                </form>
              <?php endif; ?>
              <?php if (count($domains) > 1): ?>
                <form method="POST" action="/painel/dominios/<?= (int) $d['id'] ?>/excluir" style="display:inline;" data-confirm="Remover o domínio <?= e($d['domain']) ?>?">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-danger-outline btn-sm">Remover</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php if ($d['type'] === 'custom' && ($d['status'] !== 'active' || $d['ssl_status'] !== 'active')): ?>
            <tr>
              <td colspan="7" style="background:var(--gp-bg);">
                <div class="text-sm font-semibold mb-1">Passo a passo no painel onde você comprou o domínio (ex.: Registro.br / Cloudflare):</div>
                <div class="text-xs text-muted mb-2">A propagação DNS na internet não é instantânea e pode levar de alguns minutos até 48 horas.</div>
                <div class="code-box">
1) Crie um registro do tipo TXT para comprovar que o domínio é seu:
   Nome/Host: _gestorpro-verify.<?= e($d['domain']) . "\n" ?>
   Valor TXT: <?= e($d['verification_token']) . "\n\n" ?>
2) Aponte o endereço para o servidor do GestorPro:
   - Se usar "www" (recomendado): Tipo CNAME -> <?= e($cnameTarget) . "\n" ?>
   - Se usar sem "www" (raiz):    Tipo A     -> <?= e($serverIp) ?>
                </div>
                <div class="flex gap-2 mt-2 flex-wrap">
                  <button type="button" class="btn btn-secondary btn-sm" data-copy-text="<?= e($d['verification_token']) ?>">Copiar código TXT</button>
                  <button type="button" class="btn btn-secondary btn-sm" data-copy-text="<?= e($cnameTarget) ?>">Copiar destino CNAME</button>
                </div>
              </td>
            </tr>
          <?php endif; ?>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="two-col-equal">
  <div class="card">
    <h3 class="card-title mb-2">Conectar meu domínio próprio</h3>
    <p class="text-sm text-muted">Use um endereço profissional como <code>www.minhaloja.com.br</code>.</p>
    <?php if (empty($plan['custom_domain_allowed'])): ?>
      <div class="alert alert-warning">
        Domínio próprio está disponível a partir do plano <strong>Profissional</strong>. <a href="/painel/assinatura" class="font-semibold">Ver planos</a>.
      </div>
    <?php endif; ?>
    <form method="POST" action="/painel/dominios/personalizado">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Digite seu domínio (máx. 190 caracteres)</label>
        <input type="text" name="domain" class="form-control" minlength="4" maxlength="190" placeholder="www.minhaloja.com.br" required <?= empty($plan['custom_domain_allowed']) ? 'disabled' : '' ?>>
      </div>
      <button type="submit" class="btn btn-primary" <?= empty($plan['custom_domain_allowed']) ? 'disabled' : '' ?>>Adicionar domínio próprio</button>
    </form>
  </div>

  <div class="card">
    <h3 class="card-title mb-2">Criar subdomínio gratuito</h3>
    <p class="text-sm text-muted">Ative um endereço gratuito <code>.<?= e($baseDomain) ?></code> (3 a 40 letras/números).</p>
    <form method="POST" action="/painel/dominios/subdominio">
      <?= csrf_field() ?>
      <div class="form-group">
        <label class="form-label">Nome curto sem espaços</label>
        <div class="flex items-center gap-2">
          <input type="text" name="subdomain" class="form-control" minlength="3" maxlength="40" data-mask="subdomain" placeholder="minhaloja" required>
          <span class="text-sm text-muted">.<?= e($baseDomain) ?></span>
        </div>
      </div>
      <button type="submit" class="btn btn-secondary">Ativar subdomínio</button>
    </form>
  </div>
</div>

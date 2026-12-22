<section class="lp-section">
  <div class="container" style="max-width:840px;">
    <div class="card" style="padding:36px;">
      <a href="/" class="text-sm">&larr; Voltar para o início</a>
      <h1 class="mt-3"><?= e($heading) ?></h1>
      <p class="text-sm text-muted">Última atualização: <?= date('d/m/Y') ?></p>

      <?php if ($type === 'terms'): ?>
        <h3 class="mt-4">1. Objeto da Plataforma</h3>
        <p>O GestorPro fornece infraestrutura SaaS multiempresa para criação, personalização e gerenciamento de lojas virtuais por comerciantes cadastrados.</p>
        <h3>2. Responsabilidades do Comerciante</h3>
        <p>Cada comerciante é o único responsável pelas informações de produtos, preços, tributação, entregas, atendimento aos consumidores finais e titularidade de domínios personalizados vinculados à sua conta.</p>
        <h3>3. Disponibilidade e Segurança</h3>
        <p>O GestorPro aplica isolamento de dados por empresa, criptografia de credenciais sensíveis, proteção CSRF e controles contra acessos indevidos.</p>
        <h3>4. Planos e Limites</h3>
        <p>Os recursos disponíveis (quantidade de produtos, número de lojas, domínio próprio, cupons e relatórios avançados) respeitam o plano contratado na página de Assinatura.</p>
      <?php else: ?>
        <h3 class="mt-4">1. Coleta e Finalidade dos Dados</h3>
        <p>Coletamos apenas os dados estritamente necessários para operação da conta do comerciante e processamento dos pedidos realizados nas lojas virtuais hospedadas na plataforma.</p>
        <h3>2. Dados de Pagamento</h3>
        <p>O GestorPro nunca armazena números completos de cartões de crédito ou códigos de segurança (CVV). As transações são processadas diretamente por provedores de pagamento certificados.</p>
        <h3>3. Isolamento e Retenção</h3>
        <p>Cada empresa possui acesso restrito exclusivamente aos dados da sua própria loja. Logs de auditoria registram ações críticas para rastreabilidade e segurança.</p>
        <h3>4. Contato do Encarregado (DPO)</h3>
        <p>Para solicitações relacionadas à LGPD, entre em contato pelo e-mail <a href="mailto:privacidade@gestorpro.com.br">privacidade@gestorpro.com.br</a>.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

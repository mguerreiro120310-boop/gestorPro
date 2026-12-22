# GestorPro — Plataforma SaaS de Lojas Virtuais

> **Gestão inteligente para pequenos negócios.**

O **GestorPro** é uma plataforma web SaaS multiempresa (multi-tenant) desenvolvida em **PHP 8.2+**, **MySQL 8+ / MariaDB 10.4+ (PDO)**, **HTML5**, **CSS3**, **JavaScript**, **Chart.js** e **Lucide**, permitindo que pequenos comerciantes criem, personalizem e administrem suas próprias lojas virtuais sem precisar programar.

---

## Principais Módulos Implementados

- **Landing Page Institucional**: Hero com demonstração do painel, benefícios, passo a passo, planos dinâmicos do banco, FAQ, Termos de Uso e Política de Privacidade.
- **Autenticação Completa e Segura**: Cadastro (cria usuário + empresa + loja + associação `owner` + subdomínio inicial + configurações padrão + assinatura gratuita), login, logout, verificação de e-mail, recuperação e redefinição de senha, `password_hash`/`password_verify`, proteção CSRF, sessões `HttpOnly`/`SameSite` e rate limiting em banco.
- **Isolamento Multi-Tenant Rigoroso**:
  - No painel administrativo, o tenant ativo é derivado exclusivamente da sessão no servidor + tabela `store_members`. Nunca confia em `store_id` enviado pelo navegador.
  - Na vitrine pública, o tenant é resolvido no backend a partir do hostname HTTP validado na tabela `domains` (subdomínios `*.gestorpro.com.br` e domínios próprios `www.minhaloja.com.br`), com suporte a `/loja/{slug}` e `*.localhost` em desenvolvimento local.
- **Painel Administrativo Completo**:
  - **Dashboard** com 6 KPIs reais, filtro por período e gráficos interativos Chart.js (faturamento diário, pedidos por status, produtos mais vendidos).
  - **Assistente de Configuração Inicial** (checklist interativo pós-cadastro).
  - **Produtos**: CRUD completo, preços promocionais, SKU, código de barras, peso/dimensões, destaque, múltiplas imagens com validação MIME real e limite de tamanho.
  - **Categorias**: CRUD com proteção de integridade ao excluir categorias com produtos vinculados (reatribuição ou desassociação explícita).
  - **Controle de Estoque**: Entradas, saídas, ajustes manuais, alertas de estoque baixo/zerado, histórico auditável e transações SQL (`FOR UPDATE`) que impedem vendas acima do estoque disponível.
  - **Pedidos**: Gestão de status, histórico completo, e estorno automático de estoque em caso de cancelamento.
  - **Clientes**: Base de clientes por loja com histórico de compras e endereços.
  - **Cupons**: Cupons percentuais ou fixos com pedido mínimo, limite de usos e validade (respeitando permissão do plano).
  - **Relatórios**: Filtros por período e exportação em CSV compatível com Excel.
  - **Aparência**: Logo, banner, cores primária/secundária e textos institucionais.
  - **Domínios Personalizados**: Subdomínios gratuitos, adição de domínio próprio, instruções DNS (TXT + CNAME/A), verificação DNS real, acompanhamento de SSL e troca de domínio principal.
  - **Configurações**: Dados da loja, métodos de entrega (retirada, local, frete fixo, frete grátis acima de valor) e credenciais Mercado Pago criptografadas com AES-256-GCM.
  - **Assinatura e Planos**: Controle real de limites (produtos, lojas, domínio próprio, cupons) e histórico de assinaturas.
- **Loja Virtual Pública**: Vitrine responsiva, busca, filtros por categoria e ordenação, paginação, galeria de produto, carrinho persistido em banco, cupons e checkout como visitante.
- **Pagamentos Reais (Mercado Pago)**: Integração REST para Pix / Checkout Pro / Boleto com `X-Idempotency-Key` e webhook `/webhooks/mercadopago` com validação HMAC-SHA256 (`x-signature`) e consulta oficial à API do provedor (nunca simula aprovação nem armazena dados de cartão).

---

## Como Executar Localmente (Windows / XAMPP ou Linux/macOS)

### Pré-requisitos
- PHP 8.2 ou superior com extensões `pdo_mysql`, `fileinfo`, `openssl`, `mbstring`, `curl`
- MySQL 8.0+ ou MariaDB 10.4+ (por exemplo, XAMPP ou MySQL Server)

### Passo a passo

1. **Configure o arquivo `.env`**:
   Copie `.env.example` para `.env` e ajuste as credenciais do banco (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) e gere uma chave segura para `APP_KEY`.

2. **Inicie o MySQL / MariaDB** (no XAMPP Control Panel ou serviço `MYSQL80`).

3. **Execute as migrations e seeds** (use `--demo` para criar também uma loja de demonstração pronta):
   ```powershell
   C:\xampp\php\php.exe migrar_banco.php --demo
   ```
   > Conta demo criada com `--demo`:
   > - **E-mail**: `demo@gestorpro.com.br`
   > - **Senha**: `Gestor@123`
   > - **Vitrine local**: `http://127.0.0.1:8080/loja/aura-casa`

4. **Inicie o servidor PHP na raiz do projeto**:
   ```powershell
   C:\xampp\php\php.exe -S 127.0.0.1:8080 router.php
   ```

5. **Acesse no navegador**:
   - Landing Page: `http://127.0.0.1:8080` (ou `index.php`)
   - Login do Painel: `http://127.0.0.1:8080/login` (ou `login.php`)
   - Cadastro de Nova Loja: `http://127.0.0.1:8080/cadastro` (ou `cadastro.php`)
   - Vitrine Demo: `http://127.0.0.1:8080/loja/aura-casa` (ou `loja_vitrine.php`)

6. **Execute a suíte de testes automatizados**:
   ```powershell
   C:\xampp\php\php.exe executar_testes.php
   ```

---

## Configurações Necessárias para Produção (VPS / Hospedagem PHP)

1. **DocumentRoot**: Configure o servidor web (Nginx ou Apache — exemplos em `deploy/`) para apontar exclusivamente para `public/`.
2. **Variáveis de ambiente (`.env`)**:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://gestorpro.com.br`
   - `APP_BASE_DOMAIN=gestorpro.com.br`
   - `SESSION_SECURE=true`
   - `APP_KEY=base64:<chave-aleatoria-de-32-bytes>`
3. **DNS & HTTPS**:
   - Configure registro wildcard `*.gestorpro.com.br` apontando para o IP do servidor com certificado SSL wildcard (Let's Encrypt / Certbot DNS-01).
   - Para domínios personalizados dos clientes (`www.minhaloja.com.br`), aponte `shops.gestorpro.com.br` para o servidor e utilize **Caddy (On-Demand TLS)** ou proxy reverso com emissão automática de certificado SSL após validação do domínio ativo na tabela `domains`.
4. **Pagamentos**:
   - Configure as credenciais de produção do Mercado Pago por loja em **Painel → Configurações → Pagamentos** e registre a URL `https://gestorpro.com.br/webhooks/mercadopago` no painel de desenvolvedores do Mercado Pago.
5. **Backups**:
   - Agende `deploy/backup-db.sh` no `cron` diário.

---

## Documentação Complementar

- Estrutura de pastas e responsabilidade de cada diretório: [ESTRUTURA.md](ESTRUTURA.md)
- Schema e relacionamentos do banco de dados: [database/SCHEMA.md](database/SCHEMA.md)

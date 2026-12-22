# Estrutura do Projeto — GestorPro

Organizado na raiz `C:\Users\maure\.gemini\antigravity\scratch\gestorpro` seguindo o padrão direto do `petfinder`: **todos os pontos de entrada PHP ficam na página principal (raiz)** com nomes intuitivos indicando exatamente o que cada um faz, acompanhados apenas pelas pastas essenciais de apoio.

---

## Arquivos PHP na Página Principal (Raiz)

| Arquivo PHP | O que faz |
|---|---|
| `index.php` | Página inicial (Landing Page) e roteador principal da plataforma |
| `login.php` | Tela de entrada (login) do comerciante |
| `cadastro.php` | Criação de conta, empresa e nova loja virtual |
| `recuperar_senha.php` | Solicitação e redefinição de senha por token |
| `verificar_email.php` | Confirmação de endereço de e-mail |
| `sair.php` | Logout seguro da sessão |
| `termos_privacidade.php` | Termos de uso e Política de Privacidade (LGPD) |
| `manifesto_pwa.php` | Manifesto PWA instalável |
| `painel_inicio.php` | Dashboard do lojista com KPIs, gráficos e primeiros passos |
| `painel_produtos.php` | Cadastro, edição, fotos e listagem de produtos |
| `painel_categorias.php` | Criação e organização de categorias |
| `painel_estoque.php` | Entradas, saídas, ajustes manuais e alertas de estoque |
| `painel_pedidos.php` | Gestão de pedidos, status e histórico |
| `painel_clientes.php` | Base de clientes e histórico de compras |
| `painel_cupons.php` | Cupons promocionais de desconto |
| `painel_relatorios.php` | Relatórios por período e exportação CSV |
| `painel_aparencia.php` | Cores, logotipo e banner da loja |
| `painel_dominios.php` | Subdomínios, domínio próprio, DNS e status SSL |
| `painel_configuracoes.php` | Dados gerais da loja, formas de entrega e Mercado Pago |
| `painel_assinatura.php` | Planos, limites e histórico de assinaturas |
| `painel_perfil.php` | Dados pessoais do usuário e alteração de senha |
| `painel_admin_planos.php` | Administração global dos planos SaaS |
| `loja_vitrine.php` | Vitrine inicial da loja pública |
| `loja_catalogo.php` | Catálogo completo com busca, filtros e ordenação |
| `loja_carrinho.php` | Carrinho de compras e aplicação de cupom |
| `loja_checkout.php` | Finalização do pedido como visitante |
| `webhook_mercadopago.php` | Recebimento autenticado de webhooks do Mercado Pago |
| `verificar_tls.php` | Verificação On-Demand TLS para Caddy |
| `migrar_banco.php` | Script CLI para criar banco, aplicar migrations e seed demo |
| `executar_testes.php` | Script CLI da suíte de 50 testes automatizados |
| `router.php` | Roteador local para `php -S 127.0.0.1:8080 router.php` |

---

## Pastas de Apoio (11 pastas no total)

| Pasta | O que faz |
|---|---|
| `assets/` (`css/`, `img/`, `js/`) | Folhas de estilo, ícones PWA/favicon e JavaScript do frontend |
| `uploads/` | Imagens enviadas pelos comerciantes (`.htaccess` bloqueia execução PHP) |
| `config/` | Configurações (`app`, `database`, `payments`), `rotas.php`, `functions.php` e `Validator.php` (`.htaccess` bloqueia acesso web) |
| `includes/` | Núcleo HTTP/PDO, middlewares de segurança, repositórios SQL, serviços de negócio e controladores (`.htaccess` bloqueia acesso web) |
| `telas/` | Templates HTML/PHP renderizados pelas páginas (`.htaccess` bloqueia acesso web) |
| `database/` | Migrations e seeds `.sql` + `SCHEMA.md` (`.htaccess` bloqueia acesso web) |
| `deploy/` | Configurações de produção (`nginx`, `apache`, `Caddyfile`, `backup-db.sh`) |
| `storage/` | Logs de execução (`app.log` e `mail.log`) |

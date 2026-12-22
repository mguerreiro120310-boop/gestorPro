# Documentação do Banco de Dados — GestorPro

O banco de dados do **GestorPro** utiliza **MySQL 8+ / MariaDB 10.4+** com engine `InnoDB`, charset `utf8mb4` e collation `utf8mb4_unicode_ci`.

## Isolamento Multi-Tenant

O tenant principal da plataforma é a tabela **`stores`** (associada a uma **`companies`**).  
Todas as tabelas de domínio comercial (`categories`, `products`, `product_images`, `inventory_movements`, `customers`, `customer_addresses`, `carts`, `cart_items`, `orders`, `order_items`, `order_status_history`, `payments`, `shipping_methods`, `coupons`, `coupon_redemptions`, `store_settings`, `domains`, `store_members`, `audit_logs`) possuem coluna `store_id` com **chave estrangeira (`FOREIGN KEY`)** e índices compostos começando por `store_id`.

## Mapa de Entidades e Relacionamentos

| Grupo | Tabelas | Relacionamento Principal |
|---|---|---|
| **Identidade & Segurança** | `users`, `password_resets`, `rate_limits`, `audit_logs` | `password_resets.user_id -> users.id` |
| **SaaS & Assinaturas** | `companies`, `plans`, `subscriptions` | `companies.owner_user_id -> users.id`, `subscriptions.company_id -> companies.id`, `subscriptions.plan_id -> plans.id` |
| **Lojas & Acesso** | `stores`, `store_members`, `store_settings`, `domains` | `stores.company_id -> companies.id`, `store_members(store_id, user_id)` único, `domains.domain` único globalmente |
| **Catálogo & Estoque** | `categories`, `products`, `product_images`, `inventory_movements` | `products.category_id -> categories.id (ON DELETE SET NULL)`, `inventory_movements` vincula produto, usuário e pedido |
| **Clientes & Carrinho** | `customers`, `customer_addresses`, `carts`, `cart_items` | `customers(store_id, email)` único por loja; `carts(store_id, session_token)` único |
| **Pedidos & Pagamentos** | `orders`, `order_items`, `order_status_history`, `payments` | `orders(store_id, order_number)` único; `payments.idempotency_key` único para idempotência |
| **Logística & Promoções** | `shipping_methods`, `coupons`, `coupon_redemptions` | `coupons(store_id, code)` único por loja |

## Integridade e Transações

- **Estoque em Pedidos**: O checkout executa `SELECT ... FOR UPDATE` nos produtos dentro de uma transação SQL (`BEGIN ... COMMIT`), impedindo venda acima do estoque disponível e registrando automaticamente cada movimentação em `inventory_movements`.
- **Exclusão de Categorias**: Antes de remover uma categoria, o sistema verifica se há produtos vinculados e permite reatribuir ou desassociar com segurança (e a FK possui `ON DELETE SET NULL`).
- **Pagamentos**: Nunca armazena PAN (número de cartão) ou CVV. Credenciais de gateway por loja (`mp_access_token_enc`, `mp_webhook_secret_enc`) são criptografadas com AES-256-GCM.

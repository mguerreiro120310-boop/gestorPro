-- ============================================================================
-- GestorPro — Seed 001: Planos SaaS Iniciais
-- Idempotente (ON DUPLICATE KEY UPDATE)
-- ============================================================================

INSERT INTO plans (
    slug, name, description, price_monthly, price_yearly,
    max_stores, max_products, custom_domain_allowed, advanced_reports,
    coupons_allowed, priority_support, features_json, sort_order, is_active
) VALUES
(
    'gratuito',
    'Gratuito',
    'Ideal para quem está começando a vender online sem custo inicial.',
    0.00, 0.00,
    1, 30, 0, 0, 0, 0,
    '["1 loja virtual completa","Até 30 produtos cadastrados","Subdomínio gratuito (.gestorpro.com.br)","Controle de estoque e pedidos","Checkout responsivo com Pix e cartão","Painel administrativo intuitivo"]',
    1, 1
),
(
    'profissional',
    'Profissional',
    'Para negócios em crescimento que querem marca própria e mais controle.',
    79.90, 799.00,
    2, 500, 1, 1, 1, 0,
    '["Até 2 lojas virtuais","Até 500 produtos cadastrados","Domínio próprio com HTTPS/SSL","Cupons de desconto promocionais","Relatórios gerenciais + exportação CSV","Personalização avançada de identidade visual"]',
    2, 1
),
(
    'empresarial',
    'Empresarial',
    'Estrutura completa para operações com alto volume e múltiplas marcas.',
    189.90, 1899.00,
    10, 10000, 1, 1, 1, 1,
    '["Até 10 lojas virtuais","Até 10.000 produtos cadastrados","Domínios personalizados ilimitados","Relatórios completos e auditoria","Cupons e campanhas ilimitadas","Suporte prioritário dedicado"]',
    3, 1
)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    price_monthly = VALUES(price_monthly),
    price_yearly = VALUES(price_yearly),
    max_stores = VALUES(max_stores),
    max_products = VALUES(max_products),
    custom_domain_allowed = VALUES(custom_domain_allowed),
    advanced_reports = VALUES(advanced_reports),
    coupons_allowed = VALUES(coupons_allowed),
    priority_support = VALUES(priority_support),
    features_json = VALUES(features_json),
    sort_order = VALUES(sort_order),
    is_active = VALUES(is_active);

-- ============================================================================
-- GestorPro — Migration 002: Segurança (Order Public Token, Subscription Pending Payment)
-- ============================================================================

SET NAMES utf8mb4;

-- 1. Adiciona public_token criptográfico aos pedidos para impedir enumeração pública (LGPD)
ALTER TABLE orders
    ADD COLUMN public_token VARCHAR(64) NULL AFTER order_number;

UPDATE orders
SET public_token = SUBSTRING(SHA2(CONCAT(UUID(), '-', id, '-', RAND()), 256), 1, 48)
WHERE public_token IS NULL OR public_token = '';

ALTER TABLE orders
    MODIFY COLUMN public_token VARCHAR(64) NOT NULL,
    ADD INDEX idx_orders_public_token (public_token);

-- 2. Adiciona status 'pending_payment' às assinaturas para nunca ativar plano pago sem confirmação real de pagamento
ALTER TABLE subscriptions
    MODIFY COLUMN status ENUM('pending_payment', 'active', 'trialing', 'past_due', 'cancelled') NOT NULL DEFAULT 'active';

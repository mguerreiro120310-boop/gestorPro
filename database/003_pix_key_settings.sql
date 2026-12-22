-- ============================================================================
-- GestorPro — Migration 003: Chave Pix Direta nas Configurações da Loja
-- ============================================================================

SET NAMES utf8mb4;

ALTER TABLE store_settings
    ADD COLUMN pix_key VARCHAR(140) NULL AFTER mp_webhook_secret_enc,
    ADD COLUMN pix_beneficiary_name VARCHAR(60) NULL AFTER pix_key,
    ADD COLUMN pix_city VARCHAR(40) NULL AFTER pix_beneficiary_name;

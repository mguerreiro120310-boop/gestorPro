-- ============================================================================
-- GestorPro — Migration 004: Autenticação de Clientes na Loja Virtual
-- ============================================================================

SET NAMES utf8mb4;

ALTER TABLE customers
    ADD COLUMN password_hash VARCHAR(255) NULL AFTER phone;

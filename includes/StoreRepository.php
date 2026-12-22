<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class StoreRepository
{
    public function findByIdWithSettings(int $storeId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT s.*, c.name AS company_name, c.owner_user_id,
                   ss.logo_path, ss.banner_path, ss.banner_title, ss.banner_subtitle, ss.banner_cta_text,
                   ss.primary_color, ss.secondary_color, ss.store_description,
                   ss.contact_email, ss.contact_phone, ss.whatsapp, ss.instagram, ss.address,
                   ss.payment_provider, ss.mp_public_key, ss.mp_access_token_enc, ss.mp_webhook_secret_enc,
                   ss.pix_key, ss.pix_beneficiary_name, ss.pix_city,
                   ss.enable_pix, ss.enable_credit_card, ss.enable_boleto, ss.enable_manual_order,
                   (SELECT d.domain FROM domains d WHERE d.store_id = s.id AND d.status = 'active' ORDER BY d.is_primary DESC, d.id ASC LIMIT 1) AS primary_domain
            FROM stores s
            INNER JOIN companies c ON c.id = s.company_id
            LEFT JOIN store_settings ss ON ss.store_id = s.id
            WHERE s.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $storeId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findBySlugWithSettings(string $slug): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT s.*, c.name AS company_name,
                   ss.logo_path, ss.banner_path, ss.banner_title, ss.banner_subtitle, ss.banner_cta_text,
                   ss.primary_color, ss.secondary_color, ss.store_description,
                   ss.contact_email, ss.contact_phone, ss.whatsapp, ss.instagram, ss.address,
                   ss.payment_provider, ss.mp_public_key, ss.mp_access_token_enc, ss.mp_webhook_secret_enc,
                   ss.pix_key, ss.pix_beneficiary_name, ss.pix_city,
                   ss.enable_pix, ss.enable_credit_card, ss.enable_boleto, ss.enable_manual_order,
                   (SELECT d.domain FROM domains d WHERE d.store_id = s.id AND d.status = 'active' ORDER BY d.is_primary DESC, d.id ASC LIMIT 1) AS primary_domain
            FROM stores s
            INNER JOIN companies c ON c.id = s.company_id
            LEFT JOIN store_settings ss ON ss.store_id = s.id
            WHERE s.slug = :slug AND s.status = 'active'
            LIMIT 1
        ");
        $stmt->execute(['slug' => strtolower(trim($slug))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByActiveDomain(string $domain): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT s.*, c.name AS company_name, d.domain AS matched_domain,
                   ss.logo_path, ss.banner_path, ss.banner_title, ss.banner_subtitle, ss.banner_cta_text,
                   ss.primary_color, ss.secondary_color, ss.store_description,
                   ss.contact_email, ss.contact_phone, ss.whatsapp, ss.instagram, ss.address,
                   ss.payment_provider, ss.mp_public_key, ss.mp_access_token_enc, ss.mp_webhook_secret_enc,
                   ss.pix_key, ss.pix_beneficiary_name, ss.pix_city,
                   ss.enable_pix, ss.enable_credit_card, ss.enable_boleto, ss.enable_manual_order,
                   (SELECT d2.domain FROM domains d2 WHERE d2.store_id = s.id AND d2.status = 'active' ORDER BY d2.is_primary DESC, d2.id ASC LIMIT 1) AS primary_domain
            FROM domains d
            INNER JOIN stores s ON s.id = d.store_id
            INNER JOIN companies c ON c.id = s.company_id
            LEFT JOIN store_settings ss ON ss.store_id = s.id
            WHERE d.domain = :domain
              AND d.status = 'active'
              AND s.status = 'active'
            LIMIT 1
        ");
        $stmt->execute(['domain' => strtolower(trim($domain))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findUserStores(int $userId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT s.*, sm.role AS member_role, c.name AS company_name,
                   (SELECT d.domain FROM domains d WHERE d.store_id = s.id AND d.status = 'active' ORDER BY d.is_primary DESC, d.id ASC LIMIT 1) AS primary_domain
            FROM store_members sm
            INNER JOIN stores s ON s.id = sm.store_id
            INNER JOIN companies c ON c.id = s.company_id
            WHERE sm.user_id = :user_id
            ORDER BY s.id ASC
        ");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function findMembership(int $storeId, int $userId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT sm.*, s.company_id, s.name AS store_name, s.slug
            FROM store_members sm
            INNER JOIN stores s ON s.id = sm.store_id
            WHERE sm.store_id = :store_id AND sm.user_id = :user_id
            LIMIT 1
        ");
        $stmt->execute(['store_id' => $storeId, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function slugExists(string $slug): bool
    {
        $stmt = Database::connection()->prepare("SELECT 1 FROM stores WHERE slug = :slug LIMIT 1");
        $stmt->execute(['slug' => $slug]);
        return (bool) $stmt->fetchColumn();
    }

    public function countCompanyStores(int $companyId): int
    {
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM stores WHERE company_id = :cid");
        $stmt->execute(['cid' => $companyId]);
        return (int) $stmt->fetchColumn();
    }

    public function updateStoreBasic(int $storeId, string $name, string $status): void
    {
        $stmt = Database::connection()->prepare("
            UPDATE stores SET name = :name, status = :status WHERE id = :id
        ");
        $stmt->execute(['name' => $name, 'status' => $status, 'id' => $storeId]);
    }

    public function markOnboardingCompleted(int $storeId): void
    {
        $stmt = Database::connection()->prepare("UPDATE stores SET onboarding_completed = 1 WHERE id = :id");
        $stmt->execute(['id' => $storeId]);
    }

    public function updateSettings(int $storeId, array $fields): void
    {
        $allowed = [
            'logo_path', 'banner_path', 'banner_title', 'banner_subtitle', 'banner_cta_text',
            'primary_color', 'secondary_color', 'store_description',
            'contact_email', 'contact_phone', 'whatsapp', 'instagram', 'address',
            'payment_provider', 'mp_public_key', 'mp_access_token_enc', 'mp_webhook_secret_enc',
            'pix_key', 'pix_beneficiary_name', 'pix_city',
            'enable_pix', 'enable_credit_card', 'enable_boleto', 'enable_manual_order',
        ];
        $sets = [];
        $params = ['store_id' => $storeId];
        foreach ($fields as $col => $val) {
            if (in_array($col, $allowed, true)) {
                $sets[] = "{$col} = :{$col}";
                $params[$col] = $val;
            }
        }
        if ($sets === []) {
            return;
        }
        $sql = "UPDATE store_settings SET " . implode(', ', $sets) . " WHERE store_id = :store_id";
        Database::connection()->prepare($sql)->execute($params);
    }
}

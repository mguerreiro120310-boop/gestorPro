<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class DomainRepository
{
    public function listForStore(int $storeId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT * FROM domains WHERE store_id = :store_id ORDER BY is_primary DESC, id ASC
        ");
        $stmt->execute(['store_id' => $storeId]);
        return $stmt->fetchAll();
    }

    public function findByIdForStore(int $id, int $storeId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT * FROM domains WHERE id = :id AND store_id = :store_id LIMIT 1
        ");
        $stmt->execute(['id' => $id, 'store_id' => $storeId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByDomain(string $domain): ?array
    {
        $stmt = Database::connection()->prepare("SELECT * FROM domains WHERE domain = :domain LIMIT 1");
        $stmt->execute(['domain' => strtolower(trim($domain))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = Database::connection()->prepare("
            INSERT INTO domains (
                store_id, domain, type, is_primary, verification_token,
                txt_verified, dns_pointed, ssl_status, status, last_check_message, verified_at
            ) VALUES (
                :store_id, :domain, :type, :is_primary, :verification_token,
                :txt_verified, :dns_pointed, :ssl_status, :status, :last_check_message, :verified_at
            )
        ");
        $stmt->execute([
            'store_id' => $data['store_id'],
            'domain' => strtolower(trim($data['domain'])),
            'type' => $data['type'],
            'is_primary' => $data['is_primary'] ?? 0,
            'verification_token' => $data['verification_token'],
            'txt_verified' => $data['txt_verified'] ?? 0,
            'dns_pointed' => $data['dns_pointed'] ?? 0,
            'ssl_status' => $data['ssl_status'] ?? 'pending',
            'status' => $data['status'] ?? 'pending_verification',
            'last_check_message' => $data['last_check_message'] ?? null,
            'verified_at' => $data['verified_at'] ?? null,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function updateVerification(int $id, int $storeId, array $data): void
    {
        $stmt = Database::connection()->prepare("
            UPDATE domains
            SET txt_verified = :txt_verified,
                dns_pointed = :dns_pointed,
                ssl_status = :ssl_status,
                status = :status,
                last_checked_at = NOW(),
                last_check_message = :msg,
                verified_at = CASE WHEN :is_active = 1 AND verified_at IS NULL THEN NOW() ELSE verified_at END
            WHERE id = :id AND store_id = :store_id
        ");
        $stmt->execute([
            'txt_verified' => $data['txt_verified'],
            'dns_pointed' => $data['dns_pointed'],
            'ssl_status' => $data['ssl_status'],
            'status' => $data['status'],
            'msg' => $data['last_check_message'],
            'is_active' => $data['status'] === 'active' ? 1 : 0,
            'id' => $id,
            'store_id' => $storeId,
        ]);
    }

    public function setPrimary(int $id, int $storeId): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE domains SET is_primary = 0 WHERE store_id = :s")->execute(['s' => $storeId]);
            $pdo->prepare("UPDATE domains SET is_primary = 1 WHERE id = :id AND store_id = :s AND status = 'active'")
                ->execute(['id' => $id, 's' => $storeId]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function deleteForStore(int $id, int $storeId): bool
    {
        $stmt = Database::connection()->prepare("DELETE FROM domains WHERE id = :id AND store_id = :store_id");
        $stmt->execute(['id' => $id, 'store_id' => $storeId]);
        return $stmt->rowCount() > 0;
    }
}

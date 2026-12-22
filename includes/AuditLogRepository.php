<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class AuditLogRepository
{
    public function log(
        ?int $storeId,
        ?int $userId,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $ip = null,
        ?string $userAgent = null,
        array $metadata = []
    ): void {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (store_id, user_id, action, entity_type, entity_id, ip_address, user_agent, metadata_json)
            VALUES (:store_id, :user_id, :action, :entity_type, :entity_id, :ip, :ua, :meta)
        ");
        $stmt->execute([
            'store_id' => $storeId,
            'user_id' => $userId,
            'action' => substr($action, 0, 100),
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ip' => $ip,
            'ua' => $userAgent !== null ? substr($userAgent, 0, 250) : null,
            'meta' => $metadata !== [] ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }

    public function recentForStore(int $storeId, int $limit = 20): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("
            SELECT a.*, u.full_name AS user_name
            FROM audit_logs a
            LEFT JOIN users u ON u.id = a.user_id
            WHERE a.store_id = :store_id
            ORDER BY a.created_at DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':store_id', $storeId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

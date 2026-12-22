<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Request;
use App\Core\TenantContext;
use App\Repositories\AuditLogRepository;

final class AuditService
{
    public function __construct(
        private readonly AuditLogRepository $logs = new AuditLogRepository()
    ) {
    }

    public function record(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        array $metadata = [],
        ?Request $request = null,
        ?int $storeId = null,
        ?int $userId = null
    ): void {
        try {
            $resolvedStoreId = $storeId ?? (TenantContext::store()['id'] ?? null);
            $resolvedUserId = $userId ?? TenantContext::userId();
            $this->logs->log(
                $resolvedStoreId !== null ? (int) $resolvedStoreId : null,
                $resolvedUserId,
                $action,
                $entityType,
                $entityId,
                $request?->ip() ?? ($_SERVER['REMOTE_ADDR'] ?? null),
                $request?->userAgent() ?? ($_SERVER['HTTP_USER_AGENT'] ?? null),
                $metadata
            );
        } catch (\Throwable) {
            // Auditoria não deve interromper o fluxo crítico em caso de erro secundário
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\Webhook;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\StoreRepository;
use App\Services\TenantResolver;

/**
 * Endpoint interno consultado pelo Caddy (On-Demand TLS `ask`) antes de solicitar certificado Let's Encrypt.
 * Só retorna HTTP 200 se o domínio estiver cadastrado e verificado (status = 'active') em uma loja ativa.
 */
final class InternalTlsController
{
    public function check(Request $request): Response
    {
        $expectedToken = trim((string) config('internal_tls_token', ''));
        $providedToken = trim((string) ($request->query('token') ?? $request->header('X-Internal-Token') ?? ''));
        $remoteIp = $request->ip();

        $isLoopback = in_array($remoteIp, ['127.0.0.1', '::1'], true);
        $tokenValid = $expectedToken !== '' && $providedToken !== '' && hash_equals($expectedToken, $providedToken);

        if (!$isLoopback && !$tokenValid) {
            return Response::json(['allowed' => false, 'reason' => 'forbidden'], 403);
        }

        $domain = strtolower(trim((string) $request->query('domain', '')));
        $resolver = new TenantResolver();
        if (!$resolver->isValidHostname($domain)) {
            return Response::json(['allowed' => false, 'reason' => 'invalid_hostname'], 400);
        }

        if ($resolver->isPlatformHost($domain)) {
            return Response::json(['allowed' => true, 'type' => 'platform'], 200);
        }

        $store = (new StoreRepository())->findByActiveDomain($domain);
        if ($store === null) {
            return Response::json(['allowed' => false, 'reason' => 'domain_not_active'], 403);
        }

        return Response::json(['allowed' => true, 'store_id' => (int) $store['id']], 200);
    }
}

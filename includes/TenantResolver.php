<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\StoreRepository;

final class TenantResolver
{
    public function __construct(
        private readonly StoreRepository $stores = new StoreRepository()
    ) {
    }

    /**
     * Valida estritamente o formato de hostname RFC-1123 antes de consultar o banco.
     */
    public function isValidHostname(string $host): bool
    {
        $host = strtolower(trim($host));
        if ($host === '' || strlen($host) > 253) {
            return false;
        }
        return (bool) preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)*$/', $host);
    }

    public function isPlatformHost(string $host): bool
    {
        $host = strtolower(trim($host));
        $base = strtolower((string) config('base_domain', 'gestorpro.com.br'));
        $allowed = [
            $base,
            'www.' . $base,
            'app.' . $base,
            'localhost',
            '127.0.0.1',
        ];
        if (in_array($host, $allowed, true)) {
            return true;
        }
        // Reconhece o domínio padrão do Render (*.onrender.com) como host da plataforma
        return str_ends_with($host, '.onrender.com');
    }

    /**
     * Resolve uma loja exclusivamente a partir do hostname validado no backend.
     * Suporta subdomínios (*.gestorpro.com.br), domínios personalizados (www.minhaloja.com.br)
     * e subdomínios locais (*.localhost) em ambiente de desenvolvimento.
     */
    public function resolveByHost(string $host): ?array
    {
        $host = strtolower(trim($host));
        if (!$this->isValidHostname($host) || $this->isPlatformHost($host)) {
            return null;
        }

        // 1. Busca exata na tabela domains (somente domínios com status = 'active')
        $store = $this->stores->findByActiveDomain($host);
        if ($store !== null) {
            return $store;
        }

        // 2. Fallback para versão com/sem www se domínio próprio cadastrado
        $alt = str_starts_with($host, 'www.') ? substr($host, 4) : 'www.' . $host;
        $store = $this->stores->findByActiveDomain($alt);
        if ($store !== null) {
            return $store;
        }

        // 3. Em desenvolvimento local, aceita {slug}.localhost mapeando para {slug}.{base_domain}
        if (config('env') === 'development' && str_ends_with($host, '.localhost')) {
            $slug = substr($host, 0, -strlen('.localhost'));
            if ($slug !== '' && !str_contains($slug, '.')) {
                $base = strtolower((string) config('base_domain', 'gestorpro.com.br'));
                return $this->stores->findByActiveDomain("{$slug}.{$base}");
            }
        }

        return null;
    }

    public function resolveBySlug(string $slug): ?array
    {
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            return null;
        }
        return $this->stores->findBySlugWithSettings($slug);
    }
}

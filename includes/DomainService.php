<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DomainRepository;
use DomainException;
use InvalidArgumentException;

final class DomainService
{
    public function __construct(
        private readonly DomainRepository $domains = new DomainRepository(),
        private readonly PlanLimitService $planLimits = new PlanLimitService(),
        private readonly AuditService $audit = new AuditService()
    ) {
    }

    public function normalizeDomain(string $raw): string
    {
        $domain = strtolower(trim($raw));
        $domain = (string) preg_replace('#^https?://#', '', $domain);
        $domain = explode('/', $domain)[0];
        $domain = explode(':', $domain)[0];
        return rtrim($domain, '.');
    }

    public function isValidCustomDomain(string $domain): bool
    {
        if (strlen($domain) < 4 || strlen($domain) > \App\Helpers\Validator::DOMAIN_MAX || !str_contains($domain, '.')) {
            return false;
        }
        $baseDomain = strtolower((string) config('base_domain', 'gestorpro.com.br'));
        if ($domain === $baseDomain || str_ends_with($domain, '.' . $baseDomain)) {
            return false;
        }
        return (bool) preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $domain);
    }

    public function addCustomDomain(int $storeId, int $companyId, string $rawDomain, ?int $userId = null): array
    {
        $this->planLimits->assertCanUseCustomDomain($companyId);

        $domain = $this->normalizeDomain($rawDomain);
        if (!$this->isValidCustomDomain($domain)) {
            throw new InvalidArgumentException('Informe um domínio válido até ' . \App\Helpers\Validator::DOMAIN_MAX . ' caracteres (ex.: www.minhaloja.com.br).');
        }

        $existing = $this->domains->findByDomain($domain);
        if ($existing !== null) {
            throw new DomainException('Este domínio já está vinculado a uma loja na plataforma.');
        }

        $token = 'gestorpro-verify=' . bin2hex(random_bytes(16));
        $id = $this->domains->create([
            'store_id' => $storeId,
            'domain' => $domain,
            'type' => 'custom',
            'is_primary' => 0,
            'verification_token' => $token,
            'txt_verified' => 0,
            'dns_pointed' => 0,
            'ssl_status' => 'pending',
            'status' => 'pending_verification',
            'last_check_message' => 'Aguardando criação do registro TXT e apontamento DNS.',
        ]);

        $this->audit->record('domain.custom_added', 'domain', $id, ['domain' => $domain], null, $storeId, $userId);

        return $this->domains->findByIdForStore($id, $storeId) ?? [];
    }

    public function updateSubdomain(int $storeId, string $desiredSlug, ?int $userId = null): array
    {
        $slug = slugify($desiredSlug);
        if (strlen($slug) < \App\Helpers\Validator::SUBDOMAIN_MIN || strlen($slug) > \App\Helpers\Validator::SUBDOMAIN_MAX) {
            throw new InvalidArgumentException('O subdomínio deve ter entre ' . \App\Helpers\Validator::SUBDOMAIN_MIN . ' e ' . \App\Helpers\Validator::SUBDOMAIN_MAX . ' caracteres.');
        }
        if (in_array($slug, ['www', 'app', 'api', 'admin', 'painel', 'mail', 'shops', 'gestorpro'], true)) {
            throw new InvalidArgumentException('Este subdomínio é reservado pela plataforma.');
        }

        $baseDomain = strtolower((string) config('base_domain', 'gestorpro.com.br'));
        $fullDomain = "{$slug}.{$baseDomain}";

        $existing = $this->domains->findByDomain($fullDomain);
        if ($existing !== null && (int) $existing['store_id'] !== $storeId) {
            throw new DomainException('Este subdomínio já está em uso por outra loja.');
        }
        if ($existing !== null && (int) $existing['store_id'] === $storeId) {
            return $existing;
        }

        $id = $this->domains->create([
            'store_id' => $storeId,
            'domain' => $fullDomain,
            'type' => 'subdomain',
            'is_primary' => 0,
            'verification_token' => bin2hex(random_bytes(16)),
            'txt_verified' => 1,
            'dns_pointed' => 1,
            'ssl_status' => 'active',
            'status' => 'active',
            'last_check_message' => 'Subdomínio GestorPro ativo com HTTPS wildcard.',
            'verified_at' => date('Y-m-d H:i:s'),
        ]);

        $this->audit->record('domain.subdomain_added', 'domain', $id, ['domain' => $fullDomain], null, $storeId, $userId);
        return $this->domains->findByIdForStore($id, $storeId) ?? [];
    }

    /**
     * Verifica TXT de propriedade e apontamento CNAME/A via DNS real.
     * Nunca promete ativação instantânea — informa claramente estado de propagação DNS e emissão SSL.
     */
    public function verifyCustomDomain(int $domainId, int $storeId, ?int $userId = null): array
    {
        $record = $this->domains->findByIdForStore($domainId, $storeId);
        if ($record === null) {
            throw new InvalidArgumentException('Domínio não encontrado nesta loja.');
        }
        if ($record['type'] === 'subdomain') {
            return $record;
        }

        $domain = (string) $record['domain'];
        $expectedTxt = (string) $record['verification_token'];
        $expectedCname = strtolower((string) config('cname_target', 'shops.gestorpro.com.br'));
        $expectedIp = (string) config('server_ip', '203.0.113.10');

        $txtVerified = false;
        $dnsPointed = false;

        if (config('dns_check_live', true) && function_exists('dns_get_record')) {
            // Verifica registro TXT em _gestorpro-verify.{domain} ou na raiz {domain}
            $txtHosts = ['_gestorpro-verify.' . $domain, $domain];
            foreach ($txtHosts as $host) {
                $txtRecords = @dns_get_record($host, DNS_TXT) ?: [];
                foreach ($txtRecords as $r) {
                    if (isset($r['txt']) && trim((string) $r['txt']) === $expectedTxt) {
                        $txtVerified = true;
                        break 2;
                    }
                }
            }

            // Verifica CNAME para shops.gestorpro.com.br ou registro A para IP da plataforma
            $cnameRecords = @dns_get_record($domain, DNS_CNAME) ?: [];
            foreach ($cnameRecords as $r) {
                if (isset($r['target']) && rtrim(strtolower((string) $r['target']), '.') === $expectedCname) {
                    $dnsPointed = true;
                    break;
                }
            }
            if (!$dnsPointed) {
                $aRecords = @dns_get_record($domain, DNS_A) ?: [];
                foreach ($aRecords as $r) {
                    if (isset($r['ip']) && (string) $r['ip'] === $expectedIp) {
                        $dnsPointed = true;
                        break;
                    }
                }
            }
        }

        if (!$txtVerified) {
            $status = 'pending_verification';
            $sslStatus = 'pending';
            $message = 'Registro TXT de propriedade ainda não encontrado. A propagação DNS pode levar até 48 horas.';
        } elseif (!$dnsPointed) {
            $status = 'pending_dns';
            $sslStatus = 'pending';
            $message = "Propriedade confirmada! Agora configure CNAME para {$expectedCname} (ou registro A para {$expectedIp}).";
        } else {
            // Propriedade e apontamento validados: habilita roteamento do domínio e verifica se o certificado TLS real já está ativo
            $status = 'active';
            $tlsReady = config('dns_check_live', true) && $this->hasValidTlsCertificate($domain);
            if ($tlsReady) {
                $sslStatus = 'active';
                $message = 'Domínio verificado, apontado e com certificado HTTPS válido confirmado.';
            } else {
                $sslStatus = 'issuing';
                $message = 'Domínio verificado e ativo para roteamento! Certificado SSL em emissão automática pelo proxy reverso (On-Demand TLS).';
            }
        }

        $this->domains->updateVerification($domainId, $storeId, [
            'txt_verified' => $txtVerified ? 1 : 0,
            'dns_pointed' => $dnsPointed ? 1 : 0,
            'ssl_status' => $sslStatus,
            'status' => $status,
            'last_check_message' => $message,
        ]);

        $this->audit->record('domain.verified_check', 'domain', $domainId, [
            'domain' => $domain,
            'txt_verified' => $txtVerified,
            'dns_pointed' => $dnsPointed,
            'status' => $status,
            'ssl_status' => $sslStatus,
        ], null, $storeId, $userId);

        return $this->domains->findByIdForStore($domainId, $storeId) ?? $record;
    }

    /**
     * Inspeciona handshake TLS real na porta 443 para nunca marcar SSL como 'active' sem certificado emitido de verdade.
     */
    private function hasValidTlsCertificate(string $domain): bool
    {
        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => true,
                'verify_peer_name' => true,
                'peer_name' => $domain,
            ],
        ]);
        $client = @stream_socket_client(
            "ssl://{$domain}:443",
            $errno,
            $errstr,
            3,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if (!is_resource($client)) {
            return false;
        }
        $params = stream_context_get_params($client);
        fclose($client);
        return isset($params['options']['ssl']['peer_certificate']);
    }

    public function removeDomain(int $domainId, int $storeId, ?int $userId = null): void
    {
        $all = $this->domains->listForStore($storeId);
        if (count($all) <= 1) {
            throw new DomainException('A loja precisa manter pelo menos um endereço ativo.');
        }
        $target = $this->domains->findByIdForStore($domainId, $storeId);
        if ($target === null) {
            throw new InvalidArgumentException('Domínio não encontrado.');
        }
        $this->domains->deleteForStore($domainId, $storeId);
        $this->audit->record('domain.removed', 'domain', $domainId, ['domain' => $target['domain']], null, $storeId, $userId);
    }
}

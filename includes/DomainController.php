<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\DomainRepository;
use App\Services\DomainService;
use App\Services\PlanLimitService;
use DomainException;
use InvalidArgumentException;

final class DomainController
{
    public function __construct(
        private readonly DomainRepository $domains = new DomainRepository(),
        private readonly DomainService $domainService = new DomainService(),
        private readonly PlanLimitService $planLimits = new PlanLimitService()
    ) {
    }

    public function index(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        $plan = $this->planLimits->getActivePlan((int) $store['company_id']);

        return View::render('painel_dominios', [
            'title' => 'Domínios — GestorPro',
            'pageTitle' => 'Domínios e HTTPS',
            'store' => $store,
            'domains' => $this->domains->listForStore($storeId),
            'plan' => $plan,
            'cnameTarget' => config('cname_target'),
            'serverIp' => config('server_ip'),
            'baseDomain' => config('base_domain'),
        ], 'admin');
    }

    public function addSubdomain(Request $request): Response
    {
        try {
            $created = $this->domainService->updateSubdomain(
                TenantContext::storeId(),
                (string) $request->post('subdomain', ''),
                TenantContext::userId()
            );
            Session::flash('success', 'Subdomínio ' . ($created['domain'] ?? '') . ' ativado com sucesso!');
        } catch (DomainException|InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/painel/dominios');
    }

    public function addCustom(Request $request): Response
    {
        $store = TenantContext::store();
        try {
            $created = $this->domainService->addCustomDomain(
                TenantContext::storeId(),
                (int) $store['company_id'],
                (string) $request->post('domain', ''),
                TenantContext::userId()
            );
            Session::flash('success', 'Domínio ' . ($created['domain'] ?? '') . ' adicionado! Siga as instruções de DNS abaixo e clique em "Verificar DNS".');
        } catch (DomainException|InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/painel/dominios');
    }

    public function verify(Request $request, array $params): Response
    {
        try {
            $result = $this->domainService->verifyCustomDomain(
                (int) ($params['id'] ?? 0),
                TenantContext::storeId(),
                TenantContext::userId()
            );
            $type = ($result['status'] ?? '') === 'active' ? 'success' : 'info';
            Session::flash($type, (string) ($result['last_check_message'] ?? 'Verificação concluída.'));
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/painel/dominios');
    }

    public function setPrimary(Request $request, array $params): Response
    {
        $this->domains->setPrimary((int) ($params['id'] ?? 0), TenantContext::storeId());
        Session::flash('success', 'Domínio principal atualizado.');
        return Response::redirect('/painel/dominios');
    }

    public function delete(Request $request, array $params): Response
    {
        try {
            $this->domainService->removeDomain(
                (int) ($params['id'] ?? 0),
                TenantContext::storeId(),
                TenantContext::userId()
            );
            Session::flash('success', 'Domínio removido da loja.');
        } catch (DomainException|InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/painel/dominios');
    }
}

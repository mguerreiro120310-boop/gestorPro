<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\PlanRepository;
use App\Services\AuditService;
use InvalidArgumentException;

/**
 * Gerenciamento global de planos e assinaturas SaaS (restrito a administradores da plataforma).
 */
final class PlatformAdminController
{
    public function __construct(
        private readonly PlanRepository $plans = new PlanRepository(),
        private readonly AuditService $audit = new AuditService()
    ) {
    }

    public function plans(Request $request): Response
    {
        if (!$this->isPlatformAdmin()) {
            return new Response(
                View::render('erro_403', [
                    'title' => 'Acesso restrito — GestorPro',
                    'pageTitle' => 'Acesso restrito',
                    'store' => TenantContext::store(),
                    'message' => 'Apenas administradores da plataforma GestorPro podem editar valores e limites globais dos planos.',
                ], 'admin')->body(),
                403
            );
        }

        return View::render('painel_plataforma_planos', [
            'title' => 'Planos da Plataforma — GestorPro',
            'pageTitle' => 'Administração de planos SaaS',
            'store' => TenantContext::store(),
            'plans' => $this->plans->listAllPlans(),
        ], 'admin');
    }

    public function updatePlan(Request $request, array $params): Response
    {
        if (!$this->isPlatformAdmin()) {
            return Response::json(['error' => 'Acesso negado.'], 403);
        }

        $planId = (int) ($params['id'] ?? 0);
        try {
            $this->plans->updatePlan($planId, $request->post());
            $this->audit->record('platform.plan_updated', 'plan', $planId, ['name' => $request->post('name')], $request);
            Session::flash('success', 'Plano atualizado com sucesso! Os novos valores e limites já estão em vigor.');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }

        return Response::redirect('/painel/plataforma/planos');
    }

    private function isPlatformAdmin(): bool
    {
        $user = TenantContext::user();
        return !empty($user['is_platform_admin']);
    }
}

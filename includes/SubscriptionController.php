<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\PlanRepository;
use App\Repositories\ProductRepository;
use App\Repositories\StoreRepository;
use App\Services\AuditService;
use App\Services\PaymentGateway\PaymentService;
use App\Services\PlanLimitService;
use InvalidArgumentException;

final class SubscriptionController
{
    public function __construct(
        private readonly PlanRepository $plans = new PlanRepository(),
        private readonly PlanLimitService $planLimits = new PlanLimitService(),
        private readonly ProductRepository $products = new ProductRepository(),
        private readonly StoreRepository $stores = new StoreRepository(),
        private readonly PaymentService $payments = new PaymentService(),
        private readonly AuditService $audit = new AuditService()
    ) {
    }

    public function index(Request $request): Response
    {
        $store = TenantContext::store();
        $companyId = (int) $store['company_id'];

        return View::render('painel_assinatura', [
            'title' => 'Assinatura e Planos — GestorPro',
            'pageTitle' => 'Assinatura e planos',
            'store' => $store,
            'activePlan' => $this->planLimits->getActivePlan($companyId),
            'pendingSubscription' => $this->plans->getPendingSubscriptionForCompany($companyId),
            'plans' => $this->plans->listActivePlans(),
            'history' => $this->plans->listSubscriptionHistory($companyId),
            'usage' => [
                'products' => $this->products->countForStore(TenantContext::storeId()),
                'stores' => $this->stores->countCompanyStores($companyId),
            ],
        ], 'admin');
    }

    public function changePlan(Request $request): Response
    {
        $store = TenantContext::store();
        $user = TenantContext::user();
        $planId = (int) $request->post('plan_id', 0);
        $cycle = (string) $request->post('billing_cycle', 'monthly');

        try {
            $result = $this->plans->requestPlanChange((int) $store['company_id'], $planId, $cycle);
            $this->audit->record('subscription.plan_requested', 'subscription', (int) $result['id'], [
                'plan_id' => $planId,
                'cycle' => $cycle,
                'status' => $result['status'],
            ], $request);

            if (!empty($result['requires_payment'])) {
                $pay = $this->payments->initiateSubscriptionPayment(
                    $result,
                    $result['plan'],
                    (string) ($user['email'] ?? $store['contact_email'] ?? 'cliente@gestorpro.com.br')
                );
                if (!empty($pay['payment_url'])) {
                    return Response::redirect((string) $pay['payment_url']);
                }
                Session::flash(
                    'info',
                    'Solicitação de upgrade para o plano ' . $result['plan']['name'] . ' registrada com status "Aguardando pagamento". Os novos limites serão liberados automaticamente assim que o pagamento for confirmado pelo provedor.'
                );
            } else {
                Session::flash('success', 'Seu plano foi alterado para Gratuito com sucesso.');
            }
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }

        return Response::redirect('/painel/assinatura');
    }
}

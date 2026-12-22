<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\CouponRepository;
use App\Services\PlanLimitService;
use DomainException;
use InvalidArgumentException;

final class CouponController
{
    public function __construct(
        private readonly CouponRepository $coupons = new CouponRepository(),
        private readonly PlanLimitService $planLimits = new PlanLimitService()
    ) {
    }

    public function index(Request $request): Response
    {
        $store = TenantContext::store();
        $plan = $this->planLimits->getActivePlan((int) $store['company_id']);

        return View::render('painel_cupons', [
            'title' => 'Cupons de desconto — GestorPro',
            'pageTitle' => 'Cupons de desconto',
            'store' => $store,
            'coupons' => $this->coupons->listForStore(TenantContext::storeId()),
            'plan' => $plan,
        ], 'admin');
    }

    public function store(Request $request): Response
    {
        $store = TenantContext::store();
        try {
            $this->planLimits->assertCanUseCoupons((int) $store['company_id']);
            $this->coupons->create(TenantContext::storeId(), $request->post());
            Session::flash('success', 'Cupom criado com sucesso!');
        } catch (DomainException|InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        } catch (\PDOException $e) {
            Session::flash('error', 'Já existe um cupom com este código nesta loja.');
        }

        return Response::redirect('/painel/cupons');
    }

    public function toggle(Request $request, array $params): Response
    {
        $this->coupons->toggleActive((int) ($params['id'] ?? 0), TenantContext::storeId());
        Session::flash('success', 'Status do cupom atualizado.');
        return Response::redirect('/painel/cupons');
    }

    public function delete(Request $request, array $params): Response
    {
        $this->coupons->deleteForStore((int) ($params['id'] ?? 0), TenantContext::storeId());
        Session::flash('success', 'Cupom excluído.');
        return Response::redirect('/painel/cupons');
    }
}

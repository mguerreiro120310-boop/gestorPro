<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PlanRepository;
use App\Repositories\ProductRepository;
use App\Repositories\StoreRepository;
use DomainException;

final class PlanLimitService
{
    public function __construct(
        private readonly PlanRepository $plans = new PlanRepository(),
        private readonly ProductRepository $products = new ProductRepository(),
        private readonly StoreRepository $stores = new StoreRepository()
    ) {
    }

    public function getActivePlan(int $companyId): array
    {
        $sub = $this->plans->getActiveSubscriptionForCompany($companyId);
        if ($sub !== null) {
            return $sub;
        }
        // Fallback para limites do plano gratuito se nenhuma assinatura estiver registrada
        return [
            'plan_slug' => 'gratuito',
            'plan_name' => 'Gratuito',
            'max_stores' => 1,
            'max_products' => 30,
            'custom_domain_allowed' => 0,
            'advanced_reports' => 0,
            'coupons_allowed' => 0,
            'priority_support' => 0,
            'status' => 'active',
        ];
    }

    public function assertCanCreateProduct(int $companyId, int $storeId): void
    {
        $plan = $this->getActivePlan($companyId);
        $current = $this->products->countForStore($storeId);
        $limit = (int) $plan['max_products'];
        if ($current >= $limit) {
            throw new DomainException("Limite de {$limit} produtos do plano {$plan['plan_name']} atingido. Faça upgrade na página de Assinatura para cadastrar mais produtos.");
        }
    }

    public function assertCanUseCustomDomain(int $companyId): void
    {
        $plan = $this->getActivePlan($companyId);
        if (empty($plan['custom_domain_allowed'])) {
            throw new DomainException("Domínio próprio está disponível a partir do plano Profissional. Atualize sua assinatura para habilitar este recurso.");
        }
    }

    public function assertCanUseCoupons(int $companyId): void
    {
        $plan = $this->getActivePlan($companyId);
        if (empty($plan['coupons_allowed'])) {
            throw new DomainException("Cupons de desconto estão disponíveis a partir do plano Profissional.");
        }
    }

    public function assertCanCreateStore(int $companyId): void
    {
        $plan = $this->getActivePlan($companyId);
        $current = $this->stores->countCompanyStores($companyId);
        $limit = (int) $plan['max_stores'];
        if ($current >= $limit) {
            throw new DomainException("Seu plano {$plan['plan_name']} permite até {$limit} loja(s).");
        }
    }
}

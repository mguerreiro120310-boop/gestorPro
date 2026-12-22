<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\DomainRepository;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ReportRepository;
use App\Repositories\ShippingRepository;
use App\Repositories\StoreRepository;

final class DashboardController
{
    public function index(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();

        $days = (int) $request->query('days', 30);
        if (!in_array($days, [7, 15, 30, 90, 365], true)) {
            $days = 30;
        }
        $toDate = (string) ($request->query('to') ?: date('Y-m-d'));
        $fromDate = (string) ($request->query('from') ?: date('Y-m-d', strtotime("-{$days} days")));

        $reports = new ReportRepository();
        $summary = $reports->getDashboardSummary($storeId, $fromDate, $toDate);
        $recentOrders = array_slice((new OrderRepository())->listForStore($storeId), 0, 6);

        $categoriesCount = count((new CategoryRepository())->listForStore($storeId));
        $shippingCount = count((new ShippingRepository())->listForStore($storeId, true));

        $quickSteps = [
            [
                'done' => $categoriesCount > 0,
                'icon' => 'tags',
                'title' => '1. Criar categorias',
                'desc' => 'Separe seus itens por departamento.',
                'url' => '/painel/categorias',
                'cta' => $categoriesCount > 0 ? 'Ver categorias' : 'Criar agora',
            ],
            [
                'done' => (int) $summary['total_products'] > 0,
                'icon' => 'package-plus',
                'title' => '2. Cadastrar produtos',
                'desc' => 'Adicione fotos, preços e estoque.',
                'url' => '/painel/produtos/novo',
                'cta' => (int) $summary['total_products'] > 0 ? 'Novo produto' : 'Cadastrar 1º item',
            ],
            [
                'done' => !empty($store['logo_path']) || !empty($store['banner_path']) || ($store['primary_color'] ?? '#2563EB') !== '#2563EB',
                'icon' => 'palette',
                'title' => '3. Personalizar vitrine',
                'desc' => 'Coloque seu logo, banner e cores.',
                'url' => '/painel/aparencia',
                'cta' => 'Personalizar',
            ],
            [
                'done' => $shippingCount > 0 && !empty($store['mp_access_token_enc']),
                'icon' => 'credit-card',
                'title' => '4. Frete e pagamentos',
                'desc' => 'Configure entregas e Mercado Pago.',
                'url' => '/painel/configuracoes',
                'cta' => 'Configurar',
            ],
        ];

        return View::render('painel_dashboard', [
            'title' => 'Visão geral — GestorPro',
            'pageTitle' => 'Visão geral',
            'store' => $store,
            'summary' => $summary,
            'recentOrders' => $recentOrders,
            'quickSteps' => $quickSteps,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'days' => $days,
        ], 'admin');
    }

    public function onboarding(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();

        $productsCount = (new ProductRepository())->countForStore($storeId);
        $categoriesCount = count((new CategoryRepository())->listForStore($storeId));
        $shippingCount = count((new ShippingRepository())->listForStore($storeId, true));
        $domains = (new DomainRepository())->listForStore($storeId);

        $checklist = [
            [
                'done' => $categoriesCount > 0,
                'title' => 'Crie sua primeira categoria',
                'desc' => 'Organize seus produtos para facilitar a navegação dos clientes.',
                'url' => '/painel/categorias',
                'cta' => 'Gerenciar categorias',
            ],
            [
                'done' => $productsCount > 0,
                'title' => 'Cadastre seu primeiro produto',
                'desc' => 'Adicione fotos, preço e estoque inicial para publicar na vitrine.',
                'url' => '/painel/produtos/novo',
                'cta' => 'Cadastrar produto',
            ],
            [
                'done' => !empty($store['logo_path']) || !empty($store['banner_path']),
                'title' => 'Personalize a aparência da loja',
                'desc' => 'Envie seu logotipo, escolha suas cores e configure o banner inicial.',
                'url' => '/painel/aparencia',
                'cta' => 'Personalizar loja',
            ],
            [
                'done' => $shippingCount > 0,
                'title' => 'Revise formas de entrega e pagamento',
                'desc' => 'Defina frete fixo, retirada na loja e credenciais do Mercado Pago.',
                'url' => '/painel/configuracoes',
                'cta' => 'Configurar loja',
            ],
        ];

        return View::render('painel_onboarding', [
            'title' => 'Assistente inicial — GestorPro',
            'pageTitle' => 'Assistente de configuração inicial',
            'store' => $store,
            'checklist' => $checklist,
            'domains' => $domains,
        ], 'admin');
    }

    public function completeOnboarding(Request $request): Response
    {
        (new StoreRepository())->markOnboardingCompleted(TenantContext::storeId());
        Session::flash('success', 'Configuração inicial concluída! Sua loja está pronta para vender.');
        return Response::redirect('/painel');
    }

    public function switchStore(Request $request): Response
    {
        $targetId = (int) $request->post('store_id', 0);
        $userId = (int) TenantContext::userId();
        $membership = (new StoreRepository())->findMembership($targetId, $userId);
        if ($membership === null) {
            Session::flash('error', 'Você não tem permissão para acessar esta loja.');
            return Response::redirect('/painel');
        }
        Session::set('active_store_id', $targetId);
        Session::flash('success', 'Loja ativa alterada para ' . $membership['store_name'] . '.');
        return Response::redirect('/painel');
    }
}

<?php

declare(strict_types=1);

use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RateLimitMiddleware;
use App\Controllers\LandingController;
use App\Controllers\AuthController;
use App\Controllers\PwaController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\InventoryController;
use App\Controllers\Admin\OrderController;
use App\Controllers\Admin\CustomerController;
use App\Controllers\Admin\CouponController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Admin\AppearanceController;
use App\Controllers\Admin\DomainController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\SubscriptionController;
use App\Controllers\Admin\ProfileController;
use App\Controllers\Admin\PlatformAdminController;
use App\Controllers\Storefront\StorefrontController;
use App\Controllers\Storefront\StorefrontAuthController;
use App\Controllers\Storefront\CartController;
use App\Controllers\Storefront\CheckoutController;
use App\Controllers\Webhook\PaymentWebhookController;
use App\Controllers\Webhook\InternalTlsController;

return function (Router $platform, Router $storefront): void {
    // =========================================================================
    // 1. PÁGINA INSTITUCIONAL, LEGAIS & PWA (Domínio Principal da Plataforma)
    // =========================================================================
    $platform->get('/', [LandingController::class, 'home']);
    $platform->get('/termos', [LandingController::class, 'terms']);
    $platform->get('/privacidade', [LandingController::class, 'privacy']);
    $platform->get('/manifest.webmanifest', [PwaController::class, 'platformManifest']);

    // =========================================================================
    // 2. AUTENTICAÇÃO
    // =========================================================================
    $platform->get('/login', [AuthController::class, 'showLogin']);
    $platform->post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class, RateLimitMiddleware::class]);

    $platform->get('/cadastro', [AuthController::class, 'showRegister']);
    $platform->post('/cadastro', [AuthController::class, 'register'], [CsrfMiddleware::class, RateLimitMiddleware::class]);

    $platform->get('/esqueci-senha', [AuthController::class, 'showForgotPassword']);
    $platform->post('/esqueci-senha', [AuthController::class, 'forgotPassword'], [CsrfMiddleware::class, RateLimitMiddleware::class]);

    $platform->get('/redefinir-senha', [AuthController::class, 'showResetPassword']);
    $platform->post('/redefinir-senha', [AuthController::class, 'resetPassword'], [CsrfMiddleware::class]);

    $platform->get('/verificar-email', [AuthController::class, 'verifyEmail']);
    $platform->post('/logout', [AuthController::class, 'logout'], [CsrfMiddleware::class]);

    // =========================================================================
    // 3. PAINEL ADMINISTRATIVO DO COMERCIANTE (Isolamento Multi-Tenant)
    // =========================================================================
    $adm = [AuthMiddleware::class];
    $admPost = [AuthMiddleware::class, CsrfMiddleware::class];

    $platform->get('/painel', [DashboardController::class, 'index'], $adm);
    $platform->get('/painel/inicio-rapido', [DashboardController::class, 'onboarding'], $adm);
    $platform->post('/painel/inicio-rapido/concluir', [DashboardController::class, 'completeOnboarding'], $admPost);
    $platform->post('/painel/trocar-loja', [DashboardController::class, 'switchStore'], $admPost);

    // Produtos
    $platform->get('/painel/produtos', [ProductController::class, 'index'], $adm);
    $platform->get('/painel/produtos/novo', [ProductController::class, 'createForm'], $adm);
    $platform->post('/painel/produtos/novo', [ProductController::class, 'store'], $admPost);
    $platform->get('/painel/produtos/{id}/editar', [ProductController::class, 'editForm'], $adm);
    $platform->post('/painel/produtos/{id}/editar', [ProductController::class, 'update'], $admPost);
    $platform->post('/painel/produtos/{id}/status', [ProductController::class, 'toggleStatus'], $admPost);
    $platform->post('/painel/produtos/{id}/excluir', [ProductController::class, 'delete'], $admPost);
    $platform->post('/painel/produtos/{id}/imagens/{imageId}/principal', [ProductController::class, 'setPrimaryImage'], $admPost);
    $platform->post('/painel/produtos/{id}/imagens/{imageId}/excluir', [ProductController::class, 'deleteImage'], $admPost);

    // Categorias
    $platform->get('/painel/categorias', [CategoryController::class, 'index'], $adm);
    $platform->post('/painel/categorias', [CategoryController::class, 'store'], $admPost);
    $platform->post('/painel/categorias/{id}/editar', [CategoryController::class, 'update'], $admPost);
    $platform->post('/painel/categorias/{id}/excluir', [CategoryController::class, 'delete'], $admPost);

    // Estoque
    $platform->get('/painel/estoque', [InventoryController::class, 'index'], $adm);
    $platform->post('/painel/estoque/movimentar', [InventoryController::class, 'move'], $admPost);

    // Pedidos
    $platform->get('/painel/pedidos', [OrderController::class, 'index'], $adm);
    $platform->get('/painel/pedidos/{id}', [OrderController::class, 'show'], $adm);
    $platform->post('/painel/pedidos/{id}/status', [OrderController::class, 'updateStatus'], $admPost);

    // Clientes
    $platform->get('/painel/clientes', [CustomerController::class, 'index'], $adm);
    $platform->get('/painel/clientes/{id}', [CustomerController::class, 'show'], $adm);

    // Cupons
    $platform->get('/painel/cupons', [CouponController::class, 'index'], $adm);
    $platform->post('/painel/cupons', [CouponController::class, 'store'], $admPost);
    $platform->post('/painel/cupons/{id}/status', [CouponController::class, 'toggle'], $admPost);
    $platform->post('/painel/cupons/{id}/excluir', [CouponController::class, 'delete'], $admPost);

    // Relatórios
    $platform->get('/painel/relatorios', [ReportController::class, 'index'], $adm);
    $platform->get('/painel/relatorios/exportar-csv', [ReportController::class, 'exportCsv'], $adm);

    // Aparência
    $platform->get('/painel/aparencia', [AppearanceController::class, 'index'], $adm);
    $platform->post('/painel/aparencia', [AppearanceController::class, 'update'], $admPost);

    // Domínios Personalizados
    $platform->get('/painel/dominios', [DomainController::class, 'index'], $adm);
    $platform->post('/painel/dominios/subdominio', [DomainController::class, 'addSubdomain'], $admPost);
    $platform->post('/painel/dominios/personalizado', [DomainController::class, 'addCustom'], $admPost);
    $platform->post('/painel/dominios/{id}/verificar', [DomainController::class, 'verify'], $admPost);
    $platform->post('/painel/dominios/{id}/principal', [DomainController::class, 'setPrimary'], $admPost);
    $platform->post('/painel/dominios/{id}/excluir', [DomainController::class, 'delete'], $admPost);

    // Configurações (Loja, Entregas e Pagamentos)
    $platform->get('/painel/configuracoes', [SettingsController::class, 'index'], $adm);
    $platform->post('/painel/configuracoes/geral', [SettingsController::class, 'updateGeneral'], $admPost);
    $platform->post('/painel/configuracoes/pagamentos', [SettingsController::class, 'updatePayments'], $admPost);
    $platform->post('/painel/configuracoes/entregas', [SettingsController::class, 'addShippingMethod'], $admPost);
    $platform->post('/painel/configuracoes/entregas/{id}/excluir', [SettingsController::class, 'deleteShippingMethod'], $admPost);

    // Assinatura e Planos
    $platform->get('/painel/assinatura', [SubscriptionController::class, 'index'], $adm);
    $platform->post('/painel/assinatura/alterar', [SubscriptionController::class, 'changePlan'], $admPost);

    // Perfil & Alteração de Senha
    $platform->get('/painel/perfil', [ProfileController::class, 'index'], $adm);
    $platform->post('/painel/perfil', [ProfileController::class, 'updateProfile'], $admPost);
    $platform->post('/painel/perfil/senha', [ProfileController::class, 'updatePassword'], $admPost);

    // Administração Global da Plataforma (somente is_platform_admin = 1)
    $platform->get('/painel/plataforma/planos', [PlatformAdminController::class, 'plans'], $adm);
    $platform->post('/painel/plataforma/planos/{id}', [PlatformAdminController::class, 'updatePlan'], $admPost);

    // =========================================================================
    // 4. WEBHOOKS DE PAGAMENTO & TLS INTERNO (Caddy On-Demand TLS)
    // =========================================================================
    $platform->post('/webhooks/mercadopago', [PaymentWebhookController::class, 'mercadoPago']);
    $platform->get('/internal/tls-check', [InternalTlsController::class, 'check']);

    // =========================================================================
    // 5. LOJA VIRTUAL PÚBLICA (Resolvida via Domínio ou /loja/{slug})
    // =========================================================================
    $storefront->get('/', [StorefrontController::class, 'home']);
    $storefront->get('/manifest.webmanifest', [PwaController::class, 'storeManifest']);
    $storefront->get('/catalogo', [StorefrontController::class, 'catalog']);
    $storefront->get('/categoria/{slug}', [StorefrontController::class, 'category']);
    $storefront->get('/produto/{slug}', [StorefrontController::class, 'product']);

    $storefront->get('/entrar', [StorefrontAuthController::class, 'showLogin']);
    $storefront->post('/entrar', [StorefrontAuthController::class, 'login'], [CsrfMiddleware::class, RateLimitMiddleware::class]);
    $storefront->get('/criar-conta', [StorefrontAuthController::class, 'showRegister']);
    $storefront->post('/criar-conta', [StorefrontAuthController::class, 'register'], [CsrfMiddleware::class, RateLimitMiddleware::class]);
    $storefront->post('/sair', [StorefrontAuthController::class, 'logout'], [CsrfMiddleware::class]);

    $storefront->get('/carrinho', [CartController::class, 'show']);
    $storefront->post('/carrinho/adicionar', [CartController::class, 'add'], [CsrfMiddleware::class]);
    $storefront->post('/carrinho/atualizar', [CartController::class, 'update'], [CsrfMiddleware::class]);
    $storefront->post('/carrinho/remover', [CartController::class, 'remove'], [CsrfMiddleware::class]);
    $storefront->post('/carrinho/cupom', [CartController::class, 'applyCoupon'], [CsrfMiddleware::class]);
    $storefront->post('/carrinho/cupom/remover', [CartController::class, 'removeCoupon'], [CsrfMiddleware::class]);

    $storefront->get('/checkout', [CheckoutController::class, 'show']);
    $storefront->post('/checkout', [CheckoutController::class, 'placeOrder'], [CsrfMiddleware::class]);
    $storefront->get('/pedido/{orderNumber}', [CheckoutController::class, 'confirmation']);
};

<?php

declare(strict_types=1);

/**
 * Suíte de Testes Automatizados — GestorPro
 * Testa fluxos críticos, correções de segurança, limites de entrada e PWA com banco real MySQL/MariaDB.
 *
 * Uso: php executar_testes.php
 */

require_once __DIR__ . '/includes/Application.php';

use App\Controllers\PwaController;
use App\Controllers\Webhook\InternalTlsController;
use App\Core\Application;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Core\TenantContext;
use App\Helpers\Validator;
use App\Middleware\CsrfMiddleware;
use App\Repositories\CategoryRepository;
use App\Repositories\CouponRepository;
use App\Repositories\DomainRepository;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\PlanRepository;
use App\Repositories\ProductRepository;
use App\Repositories\ShippingRepository;
use App\Repositories\StoreRepository;
use App\Services\AuthService;
use App\Services\CartService;
use App\Services\DomainService;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentGateway\MercadoPagoGateway;
use App\Services\PaymentGateway\PaymentGatewayInterface;
use App\Services\PaymentGateway\PaymentService;
use App\Services\TenantResolver;

Application::bootstrap();

$passed = 0;
$failed = 0;

function assertTrue(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}\n";
    }
}

function assertEquals(mixed $expected, mixed $actual, string $label): void
{
    assertTrue($expected == $actual, $label . " (esperado=" . var_export($expected, true) . ", obtido=" . var_export($actual, true) . ")");
}

function assertThrows(string $exceptionClass, callable $fn, string $label): void
{
    $caught = false;
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $exceptionClass) {
            $caught = true;
        }
    }
    assertTrue($caught, $label);
}

echo "=== GestorPro — Suíte de Testes Automatizados ===\n\n";

$suffix = bin2hex(random_bytes(4));
$emailA = "tenantA_{$suffix}@teste.gestorpro.local";
$emailB = "tenantB_{$suffix}@teste.gestorpro.local";

$auth = new AuthService();
$storeRepo = new StoreRepository();
$catRepo = new CategoryRepository();
$prodRepo = new ProductRepository();
$invService = new InventoryService();
$cartService = new CartService();
$orderService = new OrderService();
$orderRepo = new OrderRepository();
$shipRepo = new ShippingRepository();
$couponRepo = new CouponRepository();
$planRepo = new PlanRepository();
$domainService = new DomainService();
$domainRepo = new DomainRepository();
$resolver = new TenantResolver();

$createdUserIds = [];
$createdCompanyIds = [];

try {
    // 1. CADASTRO, LOGIN & LIMITES DE CAMPOS (Validator)
    echo "1. Cadastro, Login, Recuperação de Senha e Limites de Entrada\n";

    assertEquals('(11) 98765-4321', Validator::phone('11987654321'), 'Formatação e limite de celular com 11 dígitos');
    assertThrows(InvalidArgumentException::class, fn () => Validator::phone('11999abc'), 'Telefone bloqueia letras');
    assertThrows(InvalidArgumentException::class, fn () => Validator::phone('12345'), 'Telefone bloqueia menos de 10 dígitos');
    assertThrows(InvalidArgumentException::class, fn () => Validator::password(str_repeat('A', 73)), 'Senha bloqueia mais de 72 caracteres (limite bcrypt)');
    assertThrows(InvalidArgumentException::class, fn () => Validator::email(str_repeat('a', 150) . '@teste.com'), 'E-mail bloqueia mais de 150 caracteres');
    assertThrows(InvalidArgumentException::class, fn () => Validator::stringLength(str_repeat('X', 141), 'produto', 2, Validator::PRODUCT_NAME_MAX), 'Nome de produto bloqueia > 140 caracteres');
    assertEquals('01310-100', Validator::cep('01310100'), 'Validação e máscara de CEP com 8 dígitos');
    assertThrows(InvalidArgumentException::class, fn () => Validator::uf('XX'), 'Validação rejeita UF inexistente');

    $regA = $auth->registerMerchant([
        'full_name' => 'Comerciante Alfa',
        'company_name' => 'Alfa Comércio',
        'email' => $emailA,
        'phone' => '(11) 99999-0001',
        'password' => 'SenhaForte123',
        'password_confirm' => 'SenhaForte123',
        'store_name' => 'Loja Alfa ' . $suffix,
    ]);
    $createdUserIds[] = $regA['user_id'];
    $createdCompanyIds[] = $regA['company_id'];

    $regB = $auth->registerMerchant([
        'full_name' => 'Comerciante Beta',
        'company_name' => 'Beta Comércio',
        'email' => $emailB,
        'phone' => '11999990002',
        'password' => 'OutraSenha123',
        'password_confirm' => 'OutraSenha123',
        'store_name' => 'Loja Beta ' . $suffix,
    ]);
    $createdUserIds[] = $regB['user_id'];
    $createdCompanyIds[] = $regB['company_id'];

    assertTrue($regA['store_id'] > 0 && $regB['store_id'] > 0 && $regA['store_id'] !== $regB['store_id'], 'Criação automática de 2 tenants independentes');
    assertTrue($auth->verifyEmail($regA['verification_token']), 'Verificação de e-mail por token válido');

    $loginOk = $auth->attemptLogin($emailA, 'SenhaForte123');
    assertEquals($regA['store_id'], (int) $loginOk['store']['id'], 'Login autentica e vincula à loja correta');
    assertThrows(InvalidArgumentException::class, fn () => $auth->attemptLogin($emailA, 'SenhaErrada'), 'Login rejeita senha incorreta');

    $resetToken = $auth->requestPasswordReset($emailA);
    assertTrue($resetToken !== null && strlen($resetToken) >= 32, 'Geração de token seguro de recuperação de senha');
    $auth->resetPassword((string) $resetToken, 'NovaSenha456', 'NovaSenha456');
    $loginNew = $auth->attemptLogin($emailA, 'NovaSenha456');
    assertEquals($regA['user_id'], (int) $loginNew['user']['id'], 'Login funciona com nova senha após redefinição');

    // 2. ISOLAMENTO MULTI-TENANT & PRODUTOS/CATEGORIAS
    echo "\n2. Produtos, Categorias e Isolamento Multi-Tenant\n";
    $storeAId = (int) $regA['store_id'];
    $storeBId = (int) $regB['store_id'];

    $catA = $catRepo->create($storeAId, ['name' => 'Eletrônicos']);
    $prodA = $prodRepo->create($storeAId, [
        'category_id' => $catA,
        'name' => 'Fone Bluetooth Pro',
        'price' => 200.00,
        'promo_price' => 150.00,
        'sku' => 'FONE-A1',
        'stock_quantity' => 5,
        'status' => 'active',
    ]);

    assertTrue($prodRepo->findForStore($prodA, $storeAId) !== null, 'Loja A visualiza seu próprio produto');
    assertTrue($prodRepo->findForStore($prodA, $storeBId) === null, 'Isolamento: Loja B NÃO visualiza produto da Loja A');
    assertTrue($catRepo->findForStore($catA, $storeBId) === null, 'Isolamento: Loja B NÃO visualiza categoria da Loja A');
    assertTrue($storeRepo->findMembership($storeAId, (int) $regB['user_id']) === null, 'Controle de permissão: Usuário B não é membro da Loja A');

    // 3. ESTOQUE E PREVENÇÃO DE VENDA ACIMA DO DISPONÍVEL
    echo "\n3. Controle de Estoque e Transações\n";
    $invMove = $invService->recordManualMovement($storeAId, $prodA, 'in', 3, 'Reposição teste', (int) $regA['user_id']);
    assertEquals(8, $invMove['new'], 'Entrada de estoque atualiza de 5 para 8');
    assertThrows(InvalidArgumentException::class, fn () => $invService->recordManualMovement($storeAId, $prodA, 'out', 99, 'Saída inválida', (int) $regA['user_id']), 'Saída manual maior que saldo disponível é bloqueada');

    // 4. PLANOS SEM UPGRADE GRATUITO INDEVIDO, CUPOM FOR UPDATE, CHECKOUT & WEBHOOK CHECKOUT PRO
    echo "\n4. Assinaturas sem Ativação Gratuita, Cupom FOR UPDATE, Checkout Token LGPD e Webhook Cartão/Boleto\n";
    $plans = $planRepo->listActivePlans();
    $proPlanId = 0;
    foreach ($plans as $pl) {
        if ($pl['slug'] === 'profissional') {
            $proPlanId = (int) $pl['id'];
        }
    }
    assertTrue($proPlanId > 0, 'Plano Profissional existe no banco');

    // Solicitar plano pago NÃO deve liberar recursos antes da confirmação do pagamento!
    $pendingSub = $planRepo->requestPlanChange((int) $regA['company_id'], $proPlanId, 'monthly');
    assertEquals('pending_payment', $pendingSub['status'], 'Solicitação de plano pago nasce como pending_payment');
    assertThrows(
        DomainException::class,
        fn () => $domainService->addCustomDomain($storeAId, (int) $regA['company_id'], "www.antesdopagamento{$suffix}.com.br"),
        'Assinatura pending_payment NÃO libera recursos pagos antes do pagamento confirmado'
    );

    // Após confirmação real do pagamento, a assinatura é ativada
    $planRepo->activateSubscription((int) $pendingSub['id'], 'MP-PAY-TEST-001');

    // Plano Gratuito na Empresa B continua bloqueado
    assertThrows(
        DomainException::class,
        fn () => $domainService->addCustomDomain($storeBId, (int) $regB['company_id'], "www.lojabeta{$suffix}.com.br"),
        'Limite de plano: plano Gratuito bloqueia domínio próprio'
    );

    $couponRepo->create($storeAId, ['code' => 'DESC10', 'type' => 'percent', 'value' => 10, 'min_order_amount' => 100, 'max_uses' => 1]);

    $cartToken = 'test-cart-' . $suffix;
    assertThrows(InvalidArgumentException::class, fn () => $cartService->addItem($storeAId, $prodA, 20, $cartToken), 'Carrinho bloqueia quantidade acima do estoque disponível');

    $cartService->addItem($storeAId, $prodA, 2, $cartToken); // 2 x 150.00 = 300.00
    $cartWithCoupon = $cartService->applyCoupon($storeAId, 'DESC10', $cartToken); // 10% = 30.00
    assertEquals(300.00, $cartWithCoupon['subtotal'], 'Cálculo de subtotal usa preço promocional (2 x 150 = 300)');
    assertEquals(30.00, $cartWithCoupon['discount'], 'Cálculo de cupom percentual (10% = 30)');

    $shipMethods = $shipRepo->listForStore($storeAId, true);
    $fixedShip = null;
    foreach ($shipMethods as $sm) {
        if ($sm['type'] === 'fixed') {
            $fixedShip = $sm;
        }
    }
    assertTrue($fixedShip !== null, 'Frete fixo padrão criado no onboarding');

    // Configura credenciais criptografadas na loja A para testar reconciliação real do webhook Checkout Pro
    $storeRepo->updateSettings($storeAId, [
        'mp_access_token_enc' => encrypt_secret('TEST-ACCESS-TOKEN-STORE-A'),
        'mp_webhook_secret_enc' => encrypt_secret('WHSEC-STORE-A'),
    ]);
    $storeA = $storeRepo->findByIdWithSettings($storeAId);

    $order = $orderService->createOrderFromCart($storeA, [
        'customer_name' => 'Cliente Visitante Teste',
        'customer_email' => 'comprador@exemplo.com.br',
        'customer_phone' => '(11) 98888-7777',
        'shipping_method_id' => (int) $fixedShip['id'],
        'payment_method' => 'credit_card',
        'zip_code' => '01310-100',
        'street' => 'Av Paulista',
        'number' => '1000',
        'city' => 'São Paulo',
        'state' => 'SP',
    ], $cartToken);

    assertEquals(285.00, (float) $order['total'], 'Cálculo final do pedido (300 - 30 cupom + 15 frete = 285)');
    assertEquals('awaiting_payment', $order['status'], 'Pedido nasce aguardando pagamento');
    assertTrue(!empty($order['public_token']) && strlen((string) $order['public_token']) === 48, 'Pedido possui public_token criptográfico de 48 chars (proteção LGPD)');

    // Simula que o pagamento inicial do Checkout Pro gravou pref:PREF-123 e o webhook chegou depois com payment.id = 999888777
    $payRepo = new PaymentRepository();
    $orderPayment = $payRepo->findPendingByOrderNumber((string) $order['order_number'], $storeAId);
    assertTrue($orderPayment !== null, 'Registro de pagamento inicial criado para o pedido');
    $payRepo->updateStatus((int) $orderPayment['id'], 'pending', ['pref' => true], 'pref:PREF-12345');

    $mockGateway = new class($order['order_number']) implements PaymentGatewayInterface {
        public function __construct(private string $orderNumber) {}
        public function createOrderPayment(array $order, array $store, string $idempotencyKey): array { return []; }
        public function verifyWebhookSignature(array $headers, array $queryParams, string $webhookSecret): bool {
            return $webhookSecret === 'WHSEC-STORE-A' && ($headers['x-signature'] ?? '') === 'valid';
        }
        public function fetchPaymentStatus(string $externalPaymentId, string $accessToken): array {
            return [
                'external_id' => $externalPaymentId,
                'status' => 'approved',
                'external_reference' => $this->orderNumber,
                'payload' => ['id' => $externalPaymentId, 'status' => 'approved'],
            ];
        }
    };
    $webhookPaymentService = new PaymentService($mockGateway);
    $whRes = $webhookPaymentService->handleMercadoPagoWebhook(
        ['x-signature' => 'valid', 'x-request-id' => 'req-1'],
        ['store_id' => (string) $storeAId, 'data.id' => '999888777'],
        ['data' => ['id' => '999888777']]
    );
    assertTrue($whRes['ok'] && $whRes['code'] === 200, 'Webhook Checkout Pro reconcilia preference_id -> payment.id via external_reference');

    $orderAfterWh = $orderRepo->findForStore((int) $order['id'], $storeAId);
    assertEquals('payment_approved', $orderAfterWh['status'], 'Pedido de cartão/boleto muda automaticamente para payment_approved após webhook');

    $whIdemp = $webhookPaymentService->handleMercadoPagoWebhook(
        ['x-signature' => 'valid', 'x-request-id' => 'req-1'],
        ['store_id' => (string) $storeAId, 'data.id' => '999888777'],
        ['data' => ['id' => '999888777']]
    );
    assertTrue($whIdemp['ok'] && str_contains($whIdemp['message'], 'idempotente'), 'Reenvio do mesmo webhook é tratado de forma idempotente');

    // Cancelamento estorna estoque (8 -> 6 -> 8)
    $orderService->updateStatus((int) $order['id'], $storeAId, 'cancelled', 'Cancelamento de teste', (int) $regA['user_id']);
    $prodAfterCancel = $prodRepo->findForStore($prodA, $storeAId);
    assertEquals(8, (int) $prodAfterCancel['stock_quantity'], 'Cancelamento do pedido estorna estoque automaticamente (6 -> 8)');

    // 5. DOMÍNIOS, STATUS SSL HONESTO & CADDY ON-DEMAND TLS ENDPOINT
    echo "\n5. Domínios, Endpoint On-Demand TLS e Proteção Contra Sequestro\n";
    $resolvedSub = $resolver->resolveByHost($regA['subdomain']);
    assertTrue($resolvedSub !== null && (int) $resolvedSub['id'] === $storeAId, 'Subdomínio resolve corretamente para a Loja A');

    $customDomainName = "www.lojaalfa{$suffix}.com.br";
    $customDom = $domainService->addCustomDomain($storeAId, (int) $regA['company_id'], $customDomainName, (int) $regA['user_id']);
    assertEquals('pending_verification', $customDom['status'], 'Domínio próprio inicia pendente de verificação DNS TXT');

    $tlsController = new InternalTlsController();
    $tlsDeniedReq = new Request('GET', '/internal/tls-check', 'localhost', ['domain' => $customDomainName], [], [], ['REMOTE_ADDR' => '127.0.0.1'], '');
    assertEquals(403, $tlsController->check($tlsDeniedReq)->status(), 'Endpoint /internal/tls-check nega certificado para domínio não verificado');

    $domainRepo->updateVerification((int) $customDom['id'], $storeAId, [
        'txt_verified' => 1,
        'dns_pointed' => 1,
        'ssl_status' => 'issuing',
        'status' => 'active',
        'last_check_message' => 'Aguardando On-Demand TLS',
    ]);
    assertEquals(200, $tlsController->check($tlsDeniedReq)->status(), 'Endpoint /internal/tls-check autoriza certificado para domínio verificado');

    $planBReq = $planRepo->requestPlanChange((int) $regB['company_id'], $proPlanId, 'monthly');
    $planRepo->activateSubscription((int) $planBReq['id']);
    assertThrows(
        DomainException::class,
        fn () => $domainService->addCustomDomain($storeBId, (int) $regB['company_id'], $customDomainName, (int) $regB['user_id']),
        'Proteção contra sequestro: Loja B não pode cadastrar domínio pertencente à Loja A'
    );

    // 6. SEGURANÇA DE REDE (IP SPOOFING, OPEN REDIRECT, CRIPTOGRAFIA, HMAC) & PWA
    echo "\n6. Proteção IP Spoofing, Open Redirect, Criptografia, Webhook HMAC e PWA\n";
    $spoofedReq = new Request('POST', '/login', 'localhost', [], [], [], [
        'REMOTE_ADDR' => '198.51.100.25',
        'HTTP_X_FORWARDED_FOR' => '1.2.3.4',
    ], '');
    assertEquals('198.51.100.25', $spoofedReq->ip(), 'Request::ip() ignora X-Forwarded-For falsificado quando não há proxy confiável');

    assertEquals('/', CsrfMiddleware::safeSameOriginPath('https://atacante.evil.com/phishing', 'gestorpro.com.br'), 'CsrfMiddleware bloqueia Open Redirect externo');
    assertEquals('/painel/produtos?pagina=2', CsrfMiddleware::safeSameOriginPath('https://gestorpro.com.br/painel/produtos?pagina=2', 'gestorpro.com.br'), 'CsrfMiddleware preserva caminho relativo do mesmo host');

    $secretToken = 'APP_USR-teste-credencial-super-secreta';
    $enc = encrypt_secret($secretToken);
    assertTrue($enc !== $secretToken && decrypt_secret($enc) === $secretToken, 'Criptografia AES-256-GCM com APP_KEY validada');

    $csrf = Session::csrfToken();
    assertTrue(Session::verifyCsrf($csrf) && !Session::verifyCsrf('invalido'), 'Validação de token CSRF');

    $mp = new MercadoPagoGateway();
    $whSecret = 'whsec_test_123456';
    $ts = '1734200000';
    $reqId = 'req-abc-999';
    $dataId = '987654321';
    $manifest = "id:{$dataId};request-id:{$reqId};ts:{$ts};";
    $validSig = 'ts=' . $ts . ',v1=' . hash_hmac('sha256', $manifest, $whSecret);
    $badSig = 'ts=' . $ts . ',v1=' . hash_hmac('sha256', $manifest, 'wrong_secret');
    assertTrue($mp->verifyWebhookSignature(['x-signature' => $validSig, 'x-request-id' => $reqId], ['data.id' => $dataId], $whSecret), 'HMAC Mercado Pago aceita assinatura válida');
    assertTrue(!$mp->verifyWebhookSignature(['x-signature' => $badSig, 'x-request-id' => $reqId], ['data.id' => $dataId], $whSecret), 'HMAC Mercado Pago rejeita assinatura inválida');

    $pwa = new PwaController();
    $platManifest = json_decode($pwa->platformManifest($spoofedReq)->body(), true);
    TenantContext::setStore($storeRepo->findByIdWithSettings($storeAId));
    $storeManifest = json_decode($pwa->storeManifest($spoofedReq)->body(), true);
    assertTrue(is_array($platManifest) && ($platManifest['display'] ?? '') === 'standalone', 'PWA manifesto da plataforma válido');
    assertTrue(is_array($storeManifest) && ($storeManifest['name'] ?? '') === 'Loja Alfa ' . $suffix, 'PWA manifesto dinâmico por loja válido');
} finally {
    TenantContext::reset();
    $pdo = Database::connection();
    foreach ($createdCompanyIds as $cid) {
        $pdo->prepare("DELETE FROM companies WHERE id = :id")->execute(['id' => $cid]);
    }
    foreach ($createdUserIds as $uid) {
        $pdo->prepare("DELETE FROM users WHERE id = :id")->execute(['id' => $uid]);
    }
}

echo "\n=== Resultado: {$passed} passou | {$failed} falhou ===\n";
exit($failed > 0 ? 1 : 0);

<?php

declare(strict_types=1);

namespace App\Controllers\Storefront;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Helpers\Validator;
use App\Repositories\CategoryRepository;
use App\Services\CartService;
use InvalidArgumentException;

final class StorefrontAuthController
{
    public function __construct(
        private readonly CategoryRepository $categories = new CategoryRepository(),
        private readonly CartService $cart = new CartService()
    ) {
    }

    public function showLogin(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        if (store_customer($storeId) !== null) {
            return Response::redirect(store_url($store));
        }

        return View::render('loja_entrar', [
            'title' => 'Entrar — ' . $store['name'],
            'store' => $store,
            'categories' => $this->categories->listForStore($storeId, true),
            'cartSummary' => $this->cart->getSummary($storeId),
        ], 'storefront');
    }

    public function login(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();

        try {
            $email = Validator::email((string) $request->post('email', ''), 'e-mail');
            $password = (string) $request->post('password', '');
            if ($password === '' || strlen($password) > Validator::PASSWORD_MAX) {
                throw new InvalidArgumentException('E-mail ou senha inválidos.');
            }

            $stmt = Database::connection()->prepare("
                SELECT id, name, email, phone, password_hash
                FROM customers
                WHERE store_id = :s AND email = :e
                LIMIT 1
            ");
            $stmt->execute(['s' => $storeId, 'e' => $email]);
            $customer = $stmt->fetch();

            if (!$customer || empty($customer['password_hash']) || !password_verify($password, (string) $customer['password_hash'])) {
                throw new InvalidArgumentException('E-mail ou senha inválidos.');
            }

            $this->setLoggedCustomer($storeId, $customer);
            Session::flash('success', 'Bem-vindo(a) de volta, ' . $customer['name'] . '! Agora você já pode comprar.');
            return Response::redirect(store_url($store));
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect(store_url($store, 'entrar'));
        }
    }

    public function showRegister(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        if (store_customer($storeId) !== null) {
            return Response::redirect(store_url($store));
        }

        return View::render('loja_criar_conta', [
            'title' => 'Criar conta — ' . $store['name'],
            'store' => $store,
            'categories' => $this->categories->listForStore($storeId, true),
            'cartSummary' => $this->cart->getSummary($storeId),
        ], 'storefront');
    }

    public function register(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();

        try {
            $name = Validator::stringLength((string) $request->post('name', ''), 'nome completo', Validator::NAME_MIN, Validator::NAME_MAX);
            $email = Validator::email((string) $request->post('email', ''), 'e-mail');
            $phone = Validator::phone((string) $request->post('phone', ''), false, 'telefone');
            $password = Validator::password(
                (string) $request->post('password', ''),
                (string) $request->post('password_confirm', '')
            );

            $pdo = Database::connection();
            $stmt = $pdo->prepare("SELECT id, password_hash FROM customers WHERE store_id = :s AND email = :e LIMIT 1");
            $stmt->execute(['s' => $storeId, 'e' => $email]);
            $existing = $stmt->fetch();

            $hash = password_hash($password, PASSWORD_DEFAULT);

            if ($existing) {
                if (!empty($existing['password_hash'])) {
                    throw new InvalidArgumentException('Já existe uma conta cadastrada com este e-mail nesta loja. Faça login.');
                }
                // Cliente antigo sem senha: ativa a conta com a nova senha
                $pdo->prepare("UPDATE customers SET name = :n, phone = :p, password_hash = :h WHERE id = :id AND store_id = :s")
                    ->execute(['n' => $name, 'p' => $phone, 'h' => $hash, 'id' => (int) $existing['id'], 's' => $storeId]);
                $customerId = (int) $existing['id'];
            } else {
                $pdo->prepare("INSERT INTO customers (store_id, name, email, phone, password_hash) VALUES (:s, :n, :e, :p, :h)")
                    ->execute(['s' => $storeId, 'n' => $name, 'e' => $email, 'p' => $phone, 'h' => $hash]);
                $customerId = (int) $pdo->lastInsertId();
            }

            $this->setLoggedCustomer($storeId, [
                'id' => $customerId,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
            ]);

            Session::flash('success', 'Conta criada com sucesso! Agora você já pode adicionar produtos ao carrinho e comprar.');
            return Response::redirect(store_url($store));
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect(store_url($store, 'criar-conta'));
        }
    }

    public function logout(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        $customers = Session::get('store_customers', []);
        if (is_array($customers)) {
            unset($customers[$storeId]);
            Session::set('store_customers', $customers);
        }
        Session::flash('info', 'Você saiu da sua conta de cliente.');
        return Response::redirect(store_url($store));
    }

    private function setLoggedCustomer(int $storeId, array $customer): void
    {
        $customers = Session::get('store_customers', []);
        if (!is_array($customers)) {
            $customers = [];
        }
        $customers[$storeId] = [
            'id' => (int) $customer['id'],
            'name' => (string) $customer['name'],
            'email' => (string) $customer['email'],
            'phone' => (string) ($customer['phone'] ?? ''),
        ];
        Session::set('store_customers', $customers);
    }
}

<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Repositories\StoreRepository;
use App\Repositories\UserRepository;

/**
 * Garante autenticação válida e resolve o tenant ativo EXCLUSIVAMENTE
 * a partir da sessão no servidor + tabela store_members (nunca confia em store_id enviado pelo navegador).
 */
final class AuthMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        $userId = Session::get('user_id');
        if (empty($userId)) {
            if ($request->wantsJson()) {
                return Response::json(['error' => 'Autenticação obrigatória.'], 401);
            }
            Session::flash('warning', 'Faça login para acessar o painel administrativo.');
            return Response::redirect('/login');
        }

        $userRepo = new UserRepository();
        $user = $userRepo->findById((int) $userId);
        if ($user === null || ($user['status'] ?? 'active') !== 'active') {
            Session::destroy();
            return Response::redirect('/login');
        }

        $storeRepo = new StoreRepository();
        $activeStoreId = (int) (Session::get('active_store_id') ?? 0);

        $membership = $activeStoreId > 0 ? $storeRepo->findMembership($activeStoreId, (int) $user['id']) : null;
        if ($membership === null) {
            $userStores = $storeRepo->findUserStores((int) $user['id']);
            if ($userStores === []) {
                Session::flash('error', 'Nenhuma loja associada à sua conta.');
                return Response::redirect('/login');
            }
            $activeStoreId = (int) $userStores[0]['id'];
            Session::set('active_store_id', $activeStoreId);
            $membership = $storeRepo->findMembership($activeStoreId, (int) $user['id']);
        }

        $store = $storeRepo->findByIdWithSettings($activeStoreId);
        if ($store === null || $membership === null) {
            Session::destroy();
            return Response::redirect('/login');
        }

        TenantContext::setAuth($user, (string) $membership['role']);
        TenantContext::setStore($store);

        return $next($request);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\UserRepository;
use App\Services\AuditService;

final class ProfileController
{
    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly AuditService $audit = new AuditService()
    ) {
    }

    public function index(Request $request): Response
    {
        return View::render('painel_perfil', [
            'title' => 'Meu perfil — GestorPro',
            'pageTitle' => 'Meu perfil',
            'store' => TenantContext::store(),
            'user' => TenantContext::user(),
        ], 'admin');
    }

    public function updateProfile(Request $request): Response
    {
        try {
            $fullName = \App\Helpers\Validator::stringLength((string) $request->post('full_name', ''), 'nome completo', \App\Helpers\Validator::NAME_MIN, \App\Helpers\Validator::NAME_MAX);
            $phone = \App\Helpers\Validator::phone((string) $request->post('phone', ''), false, 'telefone');

            $userId = (int) TenantContext::userId();
            $this->users->updateProfile($userId, $fullName, $phone);
            $this->audit->record('user.profile_updated', 'user', $userId, [], $request);
            Session::flash('success', 'Perfil atualizado com sucesso!');
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/painel/perfil');
    }

    public function updatePassword(Request $request): Response
    {
        $user = TenantContext::user();
        $current = (string) $request->post('current_password', '');
        $new = (string) $request->post('new_password', '');
        $confirm = (string) $request->post('confirm_password', '');

        if (!password_verify($current, (string) $user['password_hash'])) {
            Session::flash('error', 'Senha atual incorreta.');
            return Response::redirect('/painel/perfil');
        }
        try {
            \App\Helpers\Validator::password($new, $confirm);
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/painel/perfil');
        }

        $this->users->updatePassword((int) $user['id'], password_hash($new, PASSWORD_DEFAULT));
        $this->audit->record('user.password_changed', 'user', (int) $user['id'], [], $request);
        Session::flash('success', 'Senha alterada com sucesso!');
        return Response::redirect('/painel/perfil');
    }
}

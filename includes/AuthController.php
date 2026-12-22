<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Middleware\RateLimitMiddleware;
use App\Services\AuthService;
use InvalidArgumentException;

final class AuthController
{
    public function __construct(
        private readonly AuthService $auth = new AuthService()
    ) {
    }

    public function showLogin(Request $request): Response
    {
        if (Session::get('user_id')) {
            return Response::redirect('/painel');
        }
        return View::render('auth_login', ['title' => 'Entrar — GestorPro'], 'auth');
    }

    public function login(Request $request): Response
    {
        $email = (string) $request->post('email', '');
        try {
            if (mb_strlen($email, 'UTF-8') > \App\Helpers\Validator::EMAIL_MAX || strlen((string) $request->post('password', '')) > \App\Helpers\Validator::PASSWORD_MAX) {
                throw new InvalidArgumentException('E-mail ou senha inválidos.');
            }
            $result = $this->auth->attemptLogin(
                $email,
                (string) $request->post('password', '')
            );
            RateLimitMiddleware::clearFor('/login', $request->ip(), $email);

            if (empty($result['store']['onboarding_completed'])) {
                return Response::redirect('/painel/inicio-rapido');
            }
            return Response::redirect('/painel');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/login');
        }
    }

    public function showRegister(Request $request): Response
    {
        if (Session::get('user_id')) {
            return Response::redirect('/painel');
        }
        return View::render('auth_cadastro', ['title' => 'Criar minha loja — GestorPro'], 'auth');
    }

    public function register(Request $request): Response
    {
        try {
            $created = $this->auth->registerMerchant($request->post());
            RateLimitMiddleware::clearFor('/cadastro', $request->ip());

            // Autentica automaticamente e direciona ao assistente de configuração inicial
            Session::regenerate();
            Session::set('user_id', (int) $created['user_id']);
            Session::set('active_store_id', (int) $created['store_id']);

            Session::flash('success', "Conta e loja criadas com sucesso! Seu endereço inicial é {$created['subdomain']}.");
            return Response::redirect('/painel/inicio-rapido');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/cadastro');
        }
    }

    public function showForgotPassword(Request $request): Response
    {
        return View::render('auth_esqueci_senha', ['title' => 'Recuperar senha — GestorPro'], 'auth');
    }

    public function forgotPassword(Request $request): Response
    {
        $email = trim((string) $request->post('email', ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Informe um endereço de e-mail válido.');
            return Response::redirect('/esqueci-senha');
        }

        $token = $this->auth->requestPasswordReset($email);
        $msg = 'Se existir uma conta com este e-mail, enviamos instruções de redefinição.';
        if ($token !== null && config('env') === 'development') {
            $msg .= ' (Ambiente local: link também gravado em storage/logs/mail.log)';
        }
        Session::flash('success', $msg);
        return Response::redirect('/esqueci-senha');
    }

    public function showResetPassword(Request $request): Response
    {
        $token = trim((string) $request->query('token', ''));
        return View::render('auth_redefinir_senha', [
            'title' => 'Redefinir senha — GestorPro',
            'token' => $token,
        ], 'auth');
    }

    public function resetPassword(Request $request): Response
    {
        $token = trim((string) $request->post('token', ''));
        try {
            $this->auth->resetPassword(
                $token,
                (string) $request->post('password', ''),
                (string) $request->post('password_confirm', '')
            );
            Session::flash('success', 'Senha redefinida com sucesso! Faça login com sua nova senha.');
            return Response::redirect('/login');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            return Response::redirect('/redefinir-senha?token=' . urlencode($token));
        }
    }

    public function verifyEmail(Request $request): Response
    {
        $token = trim((string) $request->query('token', ''));
        $verified = $token !== '' && $this->auth->verifyEmail($token);

        return View::render('auth_verificar_email', [
            'title' => 'Verificação de e-mail — GestorPro',
            'verified' => $verified,
        ], 'auth');
    }

    public function logout(Request $request): Response
    {
        Session::destroy();
        Session::start();
        Session::flash('success', 'Você saiu da sua conta com segurança.');
        return Response::redirect('/login');
    }
}

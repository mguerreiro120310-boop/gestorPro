<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Session;
use App\Repositories\StoreRepository;
use App\Repositories\UserRepository;
use InvalidArgumentException;
use Throwable;

final class AuthService
{
    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly StoreRepository $stores = new StoreRepository(),
        private readonly AuditService $audit = new AuditService()
    ) {
    }

    /**
     * Cadastra usuário + empresa + loja + associação owner + subdomínio inicial + configurações padrão + assinatura gratuita.
     * Tudo em uma única transação SQL.
     */
    public function registerMerchant(array $input): array
    {
        $fullName = \App\Helpers\Validator::stringLength((string) ($input['full_name'] ?? ''), 'nome completo', \App\Helpers\Validator::NAME_MIN, \App\Helpers\Validator::NAME_MAX);
        $companyName = \App\Helpers\Validator::stringLength((string) ($input['company_name'] ?? ''), 'nome da empresa', \App\Helpers\Validator::COMPANY_MIN, \App\Helpers\Validator::COMPANY_MAX);
        $email = \App\Helpers\Validator::email((string) ($input['email'] ?? ''), 'e-mail');
        $phone = \App\Helpers\Validator::phone((string) ($input['phone'] ?? ''), false, 'telefone') ?? '';
        $storeName = \App\Helpers\Validator::stringLength((string) ($input['store_name'] ?? ''), 'nome da loja', \App\Helpers\Validator::COMPANY_MIN, \App\Helpers\Validator::COMPANY_MAX);
        $passwordConfirm = (string) ($input['password_confirm'] ?? '');
        $password = \App\Helpers\Validator::password(
            (string) ($input['password'] ?? ''),
            $passwordConfirm !== '' ? $passwordConfirm : null
        );

        if ($this->users->findByEmail($email) !== null) {
            throw new InvalidArgumentException('Já existe uma conta cadastrada com este e-mail.');
        }

        $baseSlug = slugify($storeName);
        $slug = $baseSlug;
        $counter = 1;
        while ($this->stores->slugExists($slug) || $this->isReservedSlug($slug)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }

        $baseDomain = strtolower((string) config('base_domain', 'gestorpro.com.br'));
        $subdomain = "{$slug}.{$baseDomain}";
        $verificationToken = bin2hex(random_bytes(32));

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $userId = $this->users->create([
                'full_name' => $fullName,
                'email' => $email,
                'phone' => $phone !== '' ? $phone : null,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'email_verification_token' => $verificationToken,
            ]);

            $stmtComp = $pdo->prepare("
                INSERT INTO companies (owner_user_id, name, phone, email, status)
                VALUES (:owner, :name, :phone, :email, 'active')
            ");
            $stmtComp->execute([
                'owner' => $userId,
                'name' => $companyName,
                'phone' => $phone !== '' ? $phone : null,
                'email' => $email,
            ]);
            $companyId = (int) $pdo->lastInsertId();

            // Associa plano gratuito por padrão
            $planId = (int) $pdo->query("SELECT id FROM plans WHERE slug = 'gratuito' LIMIT 1")->fetchColumn();
            if ($planId > 0) {
                $pdo->prepare("
                    INSERT INTO subscriptions (company_id, plan_id, status, billing_cycle, amount, current_period_start, current_period_end)
                    VALUES (:cid, :pid, 'active', 'monthly', 0.00, NOW(), DATE_ADD(NOW(), INTERVAL 1 YEAR))
                ")->execute(['cid' => $companyId, 'pid' => $planId]);
            }

            $stmtStore = $pdo->prepare("
                INSERT INTO stores (company_id, name, slug, onboarding_completed, status)
                VALUES (:cid, :name, :slug, 0, 'active')
            ");
            $stmtStore->execute([
                'cid' => $companyId,
                'name' => $storeName,
                'slug' => $slug,
            ]);
            $storeId = (int) $pdo->lastInsertId();

            $pdo->prepare("
                INSERT INTO store_members (store_id, user_id, role)
                VALUES (:sid, :uid, 'owner')
            ")->execute(['sid' => $storeId, 'uid' => $userId]);

            $pdo->prepare("
                INSERT INTO domains (store_id, domain, type, is_primary, verification_token, txt_verified, dns_pointed, ssl_status, status, verified_at)
                VALUES (:sid, :domain, 'subdomain', 1, :token, 1, 1, 'active', 'active', NOW())
            ")->execute([
                'sid' => $storeId,
                'domain' => $subdomain,
                'token' => bin2hex(random_bytes(16)),
            ]);

            $whatsDigits = preg_replace('/\D+/', '', $phone) ?? '';
            $pdo->prepare("
                INSERT INTO store_settings (
                    store_id, banner_title, banner_subtitle, banner_cta_text,
                    primary_color, secondary_color, store_description, contact_email, contact_phone, whatsapp,
                    pix_key, pix_beneficiary_name, pix_city
                ) VALUES (
                    :sid, :btitle, :bsub, 'Ver catálogo',
                    '#2563EB', '#14233B', :desc, :email, :phone, :whats,
                    :pix_key, :pix_name, 'SAO PAULO'
                )
            ")->execute([
                'sid' => $storeId,
                'btitle' => 'Bem-vindo à ' . $storeName,
                'bsub' => 'Confira nossos produtos selecionados com entrega rápida e compra segura.',
                'desc' => 'Loja oficial ' . $storeName . '.',
                'email' => $email,
                'phone' => $phone !== '' ? $phone : null,
                'whats' => $whatsDigits !== '' ? $whatsDigits : null,
                'pix_key' => $email,
                'pix_name' => mb_substr($storeName, 0, 60),
            ]);

            // Métodos de entrega padrão iniciais
            $shipStmt = $pdo->prepare("
                INSERT INTO shipping_methods (store_id, type, name, description, price, estimated_days, is_active)
                VALUES (:sid, :type, :name, :desc, :price, :days, 1)
            ");
            $shipStmt->execute([
                'sid' => $storeId,
                'type' => 'pickup',
                'name' => 'Retirada na loja',
                'desc' => 'Combine o horário de retirada diretamente conosco.',
                'price' => 0.00,
                'days' => '1 dia útil',
            ]);
            $shipStmt->execute([
                'sid' => $storeId,
                'type' => 'fixed',
                'name' => 'Entrega Padrão',
                'desc' => 'Entrega com frete fixo para sua região.',
                'price' => 15.00,
                'days' => '3 a 5 dias úteis',
            ]);

            $pdo->commit();

            $verifyUrl = config('url') . '/verificar-email?token=' . urlencode($verificationToken);
            Logger::mail(
                $email,
                'Confirme seu e-mail no GestorPro',
                "Olá {$fullName},\n\nSua loja {$storeName} ({$subdomain}) foi criada! Confirme seu e-mail acessando: {$verifyUrl}"
            );

            $this->audit->record('auth.register', 'store', $storeId, ['subdomain' => $subdomain], null, $storeId, $userId);

            return [
                'user_id' => $userId,
                'company_id' => $companyId,
                'store_id' => $storeId,
                'slug' => $slug,
                'subdomain' => $subdomain,
                'verification_token' => $verificationToken,
            ];
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public function attemptLogin(string $email, string $password): array
    {
        $user = $this->users->findByEmail($email);
        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            throw new InvalidArgumentException('E-mail ou senha inválidos.');
        }

        if (($user['status'] ?? 'active') !== 'active') {
            throw new InvalidArgumentException('Esta conta está suspensa. Entre em contato com o suporte.');
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        $stores = $this->stores->findUserStores((int) $user['id']);
        if ($stores === []) {
            throw new InvalidArgumentException('Nenhuma loja vinculada a esta conta.');
        }

        $this->users->touchLastLogin((int) $user['id']);

        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        Session::set('active_store_id', (int) $stores[0]['id']);

        $this->audit->record('auth.login', 'user', (int) $user['id'], [], null, (int) $stores[0]['id'], (int) $user['id']);

        return ['user' => $user, 'store' => $stores[0]];
    }

    public function requestPasswordReset(string $email): ?string
    {
        $user = $this->users->findByEmail($email);
        if ($user === null) {
            return null;
        }
        $rawToken = bin2hex(random_bytes(32));
        $hash = hash('sha256', $rawToken);
        $expires = date('Y-m-d H:i:s', time() + 3600);

        $this->users->createPasswordReset((int) $user['id'], $hash, $expires);

        $resetUrl = config('url') . '/redefinir-senha?token=' . urlencode($rawToken);
        Logger::mail(
            (string) $user['email'],
            'Redefinição de senha — GestorPro',
            "Olá {$user['full_name']},\n\nUse o link abaixo (válido por 1 hora) para redefinir sua senha:\n{$resetUrl}"
        );

        $this->audit->record('auth.password_reset_requested', 'user', (int) $user['id'], [], null, null, (int) $user['id']);

        return $rawToken;
    }

    public function resetPassword(string $rawToken, string $newPassword, string $confirmPassword): void
    {
        \App\Helpers\Validator::password($newPassword, $confirmPassword);

        $hash = hash('sha256', $rawToken);
        $reset = $this->users->findValidPasswordReset($hash);
        if ($reset === null) {
            throw new InvalidArgumentException('Link de redefinição inválido ou expirado.');
        }

        $this->users->updatePassword((int) $reset['user_id'], password_hash($newPassword, PASSWORD_DEFAULT));
        $this->users->markPasswordResetUsed((int) $reset['id']);

        $this->audit->record('auth.password_reset_completed', 'user', (int) $reset['user_id'], [], null, null, (int) $reset['user_id']);
    }

    public function verifyEmail(string $token): bool
    {
        $user = $this->users->findByVerificationToken($token);
        if ($user === null) {
            return false;
        }
        $this->users->markEmailVerified((int) $user['id']);
        $this->audit->record('auth.email_verified', 'user', (int) $user['id'], [], null, null, (int) $user['id']);
        return true;
    }

    private function isReservedSlug(string $slug): bool
    {
        return in_array($slug, [
            'www', 'app', 'api', 'admin', 'painel', 'mail', 'smtp', 'ftp',
            'shops', 'cdn', 'static', 'assets', 'gestorpro', 'suporte', 'blog', 'status',
        ], true);
    }
}

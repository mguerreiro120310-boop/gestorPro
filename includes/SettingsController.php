<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\ShippingRepository;
use App\Repositories\StoreRepository;
use App\Services\AuditService;

final class SettingsController
{
    public function __construct(
        private readonly StoreRepository $stores = new StoreRepository(),
        private readonly ShippingRepository $shipping = new ShippingRepository(),
        private readonly AuditService $audit = new AuditService()
    ) {
    }

    public function index(Request $request): Response
    {
        $store = TenantContext::store();
        return View::render('painel_configuracoes', [
            'title' => 'Configurações — GestorPro',
            'pageTitle' => 'Configurações da loja',
            'store' => $store,
            'shippingMethods' => $this->shipping->listForStore(TenantContext::storeId()),
            'hasMpToken' => !empty($store['mp_access_token_enc']),
            'hasMpWebhookSecret' => !empty($store['mp_webhook_secret_enc']),
        ], 'admin');
    }

    public function updateGeneral(Request $request): Response
    {
        $storeId = TenantContext::storeId();
        $data = $request->post();
        $status = in_array($data['status'] ?? 'active', ['active', 'maintenance'], true) ? $data['status'] : 'active';

        try {
            $name = \App\Helpers\Validator::stringLength((string) ($data['store_name'] ?? ''), 'nome da loja', \App\Helpers\Validator::COMPANY_MIN, \App\Helpers\Validator::COMPANY_MAX);
            $contactEmailRaw = trim((string) ($data['contact_email'] ?? ''));
            $contactEmail = $contactEmailRaw !== '' ? \App\Helpers\Validator::email($contactEmailRaw, 'e-mail de atendimento') : null;
            $contactPhone = \App\Helpers\Validator::phone((string) ($data['contact_phone'] ?? ''), false, 'telefone');

            $whatsDigits = preg_replace('/\D+/', '', (string) ($data['whatsapp'] ?? '')) ?? '';
            if ($whatsDigits !== '' && (strlen($whatsDigits) < 10 || strlen($whatsDigits) > 13)) {
                throw new \InvalidArgumentException('O WhatsApp deve conter entre 10 e 13 números (ex.: 5511999990000).');
            }
            $instagram = \App\Helpers\Validator::stringLength((string) ($data['instagram'] ?? ''), 'Instagram', 0, \App\Helpers\Validator::INSTAGRAM_MAX, false);
            $address = \App\Helpers\Validator::stringLength((string) ($data['address'] ?? ''), 'endereço', 0, \App\Helpers\Validator::ADDRESS_MAX, false);

            $this->stores->updateStoreBasic($storeId, $name, $status);
            $this->stores->updateSettings($storeId, [
                'contact_email' => $contactEmail,
                'contact_phone' => $contactPhone,
                'whatsapp' => $whatsDigits !== '' ? $whatsDigits : null,
                'instagram' => $instagram !== '' ? $instagram : null,
                'address' => $address !== '' ? $address : null,
            ]);

            $this->audit->record('store.settings_updated', 'store', $storeId, [], $request);
            Session::flash('success', 'Dados gerais da loja salvos!');
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/painel/configuracoes');
    }

    public function updatePayments(Request $request): Response
    {
        $storeId = TenantContext::storeId();
        $data = $request->post();

        try {
            $pixKey = \App\Helpers\Validator::stringLength((string) ($data['pix_key'] ?? ''), 'Chave Pix', 0, 140, false);
            $pixName = \App\Helpers\Validator::stringLength((string) ($data['pix_beneficiary_name'] ?? ''), 'nome do recebedor Pix', 0, 60, false);
            $pixCity = \App\Helpers\Validator::stringLength((string) ($data['pix_city'] ?? ''), 'cidade do recebedor Pix', 0, 40, false);

            $fields = [
                'payment_provider' => 'mercadopago',
                'pix_key' => $pixKey !== '' ? $pixKey : null,
                'pix_beneficiary_name' => $pixName !== '' ? $pixName : null,
                'pix_city' => $pixCity !== '' ? $pixCity : null,
                'mp_public_key' => trim((string) ($data['mp_public_key'] ?? '')) ?: null,
                'enable_pix' => !empty($data['enable_pix']) ? 1 : 0,
                'enable_credit_card' => !empty($data['enable_credit_card']) ? 1 : 0,
                'enable_boleto' => !empty($data['enable_boleto']) ? 1 : 0,
            ];

            if (!empty($data['clear_mp_credentials'])) {
                $fields['mp_public_key'] = null;
                $fields['mp_access_token_enc'] = null;
                $fields['mp_webhook_secret_enc'] = null;
            } else {
                $rawToken = trim((string) ($data['mp_access_token'] ?? ''));
                if ($rawToken !== '') {
                    $fields['mp_access_token_enc'] = encrypt_secret($rawToken);
                }

                $rawSecret = trim((string) ($data['mp_webhook_secret'] ?? ''));
                if ($rawSecret !== '') {
                    $fields['mp_webhook_secret_enc'] = encrypt_secret($rawSecret);
                }
            }

            $this->stores->updateSettings($storeId, $fields);
            $this->audit->record('store.payment_settings_updated', 'store', $storeId, [], $request);
            Session::flash('success', 'Configurações de pagamento e Chave Pix salvas com segurança!');
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/painel/configuracoes');
    }

    public function addShippingMethod(Request $request): Response
    {
        $post = $request->post();
        try {
            $post['name'] = \App\Helpers\Validator::stringLength((string) ($post['name'] ?? ''), 'nome da forma de entrega', 2, 80);
            $post['description'] = \App\Helpers\Validator::stringLength((string) ($post['description'] ?? ''), 'descrição', 0, 200, false);
            $post['estimated_days'] = \App\Helpers\Validator::stringLength((string) ($post['estimated_days'] ?? ''), 'prazo estimado', 0, 50, false);
            $post['regions'] = \App\Helpers\Validator::stringLength((string) ($post['regions'] ?? ''), 'regiões atendidas', 0, 250, false);
            $post['price'] = \App\Helpers\Validator::decimal($post['price'] ?? 0, 'taxa de frete', 0, 9999.99, false) ?? 0.0;
            if (($post['free_above_amount'] ?? '') !== '') {
                $post['free_above_amount'] = \App\Helpers\Validator::decimal($post['free_above_amount'], 'frete grátis a partir de', 0.01, \App\Helpers\Validator::PRICE_MAX, false);
            }
            $this->shipping->create(TenantContext::storeId(), $post);
            Session::flash('success', 'Forma de entrega adicionada!');
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect('/painel/configuracoes');
    }

    public function deleteShippingMethod(Request $request, array $params): Response
    {
        $this->shipping->deleteForStore((int) ($params['id'] ?? 0), TenantContext::storeId());
        Session::flash('success', 'Forma de entrega removida.');
        return Response::redirect('/painel/configuracoes');
    }
}

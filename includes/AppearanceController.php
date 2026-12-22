<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\TenantContext;
use App\Core\View;
use App\Repositories\StoreRepository;
use App\Services\AuditService;
use App\Services\UploadService;
use InvalidArgumentException;

final class AppearanceController
{
    public function __construct(
        private readonly StoreRepository $stores = new StoreRepository(),
        private readonly UploadService $uploads = new UploadService(),
        private readonly AuditService $audit = new AuditService()
    ) {
    }

    public function index(Request $request): Response
    {
        return View::render('painel_aparencia', [
            'title' => 'Aparência da loja — GestorPro',
            'pageTitle' => 'Aparência da loja',
            'store' => TenantContext::store(),
        ], 'admin');
    }

    public function update(Request $request): Response
    {
        $store = TenantContext::store();
        $storeId = TenantContext::storeId();
        $data = $request->post();

        $primary = (string) ($data['primary_color'] ?? '#2563EB');
        $secondary = (string) ($data['secondary_color'] ?? '#14233B');
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $primary)) {
            $primary = '#2563EB';
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $secondary)) {
            $secondary = '#14233B';
        }

        try {
            $fields = [
                'primary_color' => strtoupper($primary),
                'secondary_color' => strtoupper($secondary),
                'banner_title' => \App\Helpers\Validator::stringLength((string) ($data['banner_title'] ?? ''), 'título do banner', 0, \App\Helpers\Validator::BANNER_TITLE_MAX, false) ?: null,
                'banner_subtitle' => \App\Helpers\Validator::stringLength((string) ($data['banner_subtitle'] ?? ''), 'subtítulo do banner', 0, \App\Helpers\Validator::BANNER_SUBTITLE_MAX, false) ?: null,
                'banner_cta_text' => \App\Helpers\Validator::stringLength((string) ($data['banner_cta_text'] ?? 'Ver produtos'), 'texto do botão', 0, \App\Helpers\Validator::BANNER_CTA_MAX, false) ?: 'Ver produtos',
                'store_description' => \App\Helpers\Validator::stringLength((string) ($data['store_description'] ?? ''), 'descrição institucional', 0, \App\Helpers\Validator::STORE_DESC_MAX, false) ?: null,
            ];

            $logoFile = $request->file('logo');
            if ($logoFile !== null && (int) ($logoFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $newLogo = $this->uploads->uploadImage($logoFile, 'stores');
                $this->uploads->deletePublicFile($store['logo_path'] ?? null);
                $fields['logo_path'] = $newLogo;
            }

            $bannerFile = $request->file('banner');
            if ($bannerFile !== null && (int) ($bannerFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $newBanner = $this->uploads->uploadImage($bannerFile, 'stores');
                $this->uploads->deletePublicFile($store['banner_path'] ?? null);
                $fields['banner_path'] = $newBanner;
            }

            $this->stores->updateSettings($storeId, $fields);
            $this->audit->record('store.appearance_updated', 'store', $storeId, [], $request);
            Session::flash('success', 'Identidade visual da loja atualizada!');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }

        return Response::redirect('/painel/aparencia');
    }
}

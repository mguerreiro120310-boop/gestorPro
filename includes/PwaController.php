<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\TenantContext;

final class PwaController
{
    public function platformManifest(Request $request): Response
    {
        $manifest = [
            'id' => '/painel',
            'name' => 'GestorPro — Painel do Lojista',
            'short_name' => 'GestorPro',
            'description' => 'Gestão inteligente para pequenos negócios. Administre produtos, estoque e pedidos no celular ou computador.',
            'lang' => 'pt-BR',
            'start_url' => '/painel',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#14233B',
            'theme_color' => '#2563EB',
            'icons' => [
                [
                    'src' => '/assets/img/icon-192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => '/assets/img/icon-512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any maskable',
                ],
                [
                    'src' => '/assets/img/icon.svg',
                    'sizes' => 'any',
                    'type' => 'image/svg+xml',
                    'purpose' => 'any',
                ],
            ],
            'shortcuts' => [
                [
                    'name' => 'Visão geral',
                    'short_name' => 'Dashboard',
                    'url' => '/painel',
                    'icons' => [['src' => '/assets/img/icon-192.png', 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Novo produto',
                    'short_name' => 'Novo produto',
                    'url' => '/painel/produtos/novo',
                    'icons' => [['src' => '/assets/img/icon-192.png', 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Pedidos recebidos',
                    'short_name' => 'Pedidos',
                    'url' => '/painel/pedidos',
                    'icons' => [['src' => '/assets/img/icon-192.png', 'sizes' => '192x192']],
                ],
            ],
        ];

        return new Response(
            (string) json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
            200,
            ['Content-Type' => 'application/manifest+json; charset=UTF-8']
        );
    }

    public function storeManifest(Request $request): Response
    {
        $store = TenantContext::store();
        if ($store === null) {
            return $this->platformManifest($request);
        }

        $startUrl = store_url($store);
        if ($startUrl === '') {
            $startUrl = '/';
        }
        $scope = $startUrl === '/' ? '/' : rtrim($startUrl, '/') . '/';

        $icons = [
            [
                'src' => '/assets/img/icon-192.png',
                'sizes' => '192x192',
                'type' => 'image/png',
                'purpose' => 'any',
            ],
            [
                'src' => '/assets/img/icon-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'any maskable',
            ],
        ];
        if (!empty($store['logo_path'])) {
            array_unshift($icons, [
                'src' => (string) $store['logo_path'],
                'sizes' => '192x192',
                'purpose' => 'any',
            ]);
        }

        $manifest = [
            'id' => $startUrl,
            'name' => (string) $store['name'],
            'short_name' => mb_substr((string) $store['name'], 0, 20),
            'description' => (string) ($store['store_description'] ?: 'Compre online em ' . $store['name']),
            'lang' => 'pt-BR',
            'start_url' => $startUrl,
            'scope' => $scope,
            'display' => 'standalone',
            'background_color' => (string) ($store['secondary_color'] ?? '#14233B'),
            'theme_color' => (string) ($store['primary_color'] ?? '#2563EB'),
            'icons' => $icons,
        ];

        return new Response(
            (string) json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
            200,
            ['Content-Type' => 'application/manifest+json; charset=UTF-8']
        );
    }
}

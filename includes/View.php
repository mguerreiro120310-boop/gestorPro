<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    private const LEGACY_LAYOUT_MAP = [
        'public' => 'layout_publico',
        'auth' => 'layout_auth',
        'admin' => 'layout_admin',
        'storefront' => 'layout_loja',
    ];

    public static function render(string $template, array $data = [], ?string $layout = null, int $status = 200): Response
    {
        $telasPath = dirname(__DIR__) . '/telas/';
        $viewFile = $telasPath . $template . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException("Tela (view) não encontrada: {$template}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout !== null) {
            $resolvedLayout = self::LEGACY_LAYOUT_MAP[$layout] ?? $layout;
            $layoutFile = $telasPath . $resolvedLayout . '.php';
            if (!is_file($layoutFile)) {
                throw new RuntimeException("Layout não encontrado: {$resolvedLayout}");
            }
            ob_start();
            require $layoutFile;
            $content = (string) ob_get_clean();
        }

        return Response::html($content, $status);
    }
}

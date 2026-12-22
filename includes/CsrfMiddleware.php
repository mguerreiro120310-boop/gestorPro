<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

final class CsrfMiddleware
{
    public function handle(Request $request, callable $next): Response
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $token = (string) ($request->post('_csrf_token') ?? $request->header('X-CSRF-Token') ?? '');
            if (!Session::verifyCsrf($token)) {
                if ($request->wantsJson()) {
                    return Response::json(['error' => 'Token CSRF inválido ou expirado. Recarregue a página.'], 419);
                }
                Session::flash('error', 'Sua sessão de formulário expirou. Tente enviar novamente.');
                return Response::redirect(self::safeSameOriginPath($request->header('Referer'), $request->host()));
            }
        }

        return $next($request);
    }

    /**
     * Previne Open Redirect validando estritamente que o Referer pertence ao mesmo host e retornando apenas caminho relativo.
     */
    public static function safeSameOriginPath(?string $referer, string $expectedHost): string
    {
        if ($referer === null || trim($referer) === '') {
            return '/';
        }
        $parts = parse_url(trim($referer));
        if (!is_array($parts)) {
            return '/';
        }
        if (isset($parts['host']) && strtolower((string) $parts['host']) !== strtolower($expectedHost)) {
            return '/';
        }
        $path = (string) ($parts['path'] ?? '/');
        if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//') || str_starts_with($path, '/\\')) {
            return '/';
        }
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';
        return $path . $query;
    }
}

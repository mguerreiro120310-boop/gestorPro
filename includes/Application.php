<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\TenantResolver;
use Throwable;

final class Application
{
    private const NAMESPACE_MAP = [
        'App\\Core\\' => '/includes/',
        'App\\Middleware\\' => '/includes/',
        'App\\Repositories\\' => '/includes/',
        'App\\Services\\PaymentGateway\\' => '/includes/',
        'App\\Services\\' => '/includes/',
        'App\\Controllers\\Admin\\' => '/includes/',
        'App\\Controllers\\Storefront\\' => '/includes/',
        'App\\Controllers\\Webhook\\' => '/includes/',
        'App\\Controllers\\' => '/includes/',
        'App\\Helpers\\' => '/config/',
    ];

    public static function bootstrap(): void
    {
        $rootDir = dirname(__DIR__);

        spl_autoload_register(function (string $class) use ($rootDir): void {
            foreach (self::NAMESPACE_MAP as $prefix => $subDir) {
                if (str_starts_with($class, $prefix)) {
                    $relative = substr($class, strlen($prefix));
                    $file = $rootDir . $subDir . str_replace('\\', '/', $relative) . '.php';
                    if (is_file($file)) {
                        require_once $file;
                        return;
                    }
                }
            }
        });

        require_once $rootDir . '/config/functions.php';
        Env::load($rootDir . '/.env');

        date_default_timezone_set((string) config('timezone', 'America/Sao_Paulo'));
        if (config('env') === 'production') {
            app_encryption_key();
        }
        Session::start();
    }

    public function run(?string $forcedPath = null): void
    {
        TenantContext::reset();
        if ($forcedPath !== null) {
            $_SERVER['REQUEST_URI'] = $forcedPath . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
        }
        $request = Request::capture();

        try {
            $response = $this->handleRequest($request);
        } catch (Throwable $e) {
            Logger::error('Unhandled exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            if ($request->wantsJson()) {
                $payload = ['error' => 'Erro interno no servidor.'];
                if (config('debug', false)) {
                    $payload['detail'] = $e->getMessage();
                }
                $response = Response::json($payload, 500);
            } else {
                $response = View::render('erro_500', [
                    'title' => 'Erro interno',
                    'debugMessage' => config('debug', false) ? $e->getMessage() . ' em ' . $e->getFile() . ':' . $e->getLine() : null,
                ], 'layout_publico', 500);
            }
        }

        $response->send();
    }

    public function handleRequest(Request $request): Response
    {
        $platformRouter = new Router();
        $storefrontRouter = new Router();

        $routeRegistrar = require dirname(__DIR__) . '/config/rotas.php';
        $routeRegistrar($platformRouter, $storefrontRouter);

        // Webhooks e verificação TLS interna (Caddy On-Demand TLS) sempre processados no roteador principal
        if (str_starts_with($request->path(), '/webhooks/') || $request->path() === '/internal/tls-check') {
            return $platformRouter->dispatch($request);
        }

        $resolver = new TenantResolver();

        // 1. Resolução real de loja pelo Host HTTP validado (subdomínio ou domínio próprio)
        $hostStore = $resolver->resolveByHost($request->host());
        if ($hostStore !== null) {
            $hostStore['__base_prefix'] = '';
            TenantContext::setStore($hostStore);
            return $storefrontRouter->dispatch($request);
        }

        // 2. Se o host não for o domínio principal da plataforma (nem localhost), rejeitar domínio não cadastrado com HTTP 404
        if (!$resolver->isPlatformHost($request->host())) {
            return View::render('erro_404', [
                'title' => 'Loja não encontrada',
                'message' => 'O domínio "' . $request->host() . '" ainda não está ativo ou vinculado a uma loja no GestorPro.',
            ], 'layout_publico', 404);
        }

        // 3. Acesso à loja por /loja/{slug} no host da plataforma (preview / desenvolvimento local)
        if (preg_match('#^/loja/([a-z0-9-]+)(/.*)?$#', $request->path(), $m)) {
            $slug = $m[1];
            $subPath = isset($m[2]) && $m[2] !== '' ? $m[2] : '/';
            $store = $resolver->resolveBySlug($slug);
            if ($store === null) {
                return View::render('erro_404', [
                    'title' => 'Loja não encontrada',
                    'message' => 'A loja solicitada não existe ou está indisponível no momento.',
                ], 'layout_publico', 404);
            }
            $store['__base_prefix'] = '/loja/' . $slug;
            TenantContext::setStore($store);
            return $storefrontRouter->dispatch($request, $subPath);
        }

        // 4. Rotas institucionais, autenticação e painel administrativo
        return $platformRouter->dispatch($request);
    }
}

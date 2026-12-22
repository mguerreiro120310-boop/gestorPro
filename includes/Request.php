<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly string $host,
        private readonly array $query,
        private readonly array $post,
        private readonly array $files,
        private readonly array $server,
        private readonly string $rawBody
    ) {
    }

    public static function capture(): self
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'POST' && isset($_POST['_method'])) {
            $override = strtoupper((string) $_POST['_method']);
            if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = $override;
            }
        }

        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';

        // Remove o prefixo da subpasta (ex.: /gestorpro no XAMPP) antes do roteamento
        $basePath = app_base_path();
        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            $path = substr($path, strlen($basePath)) ?: '/';
        }

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        $hostHeader = (string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost');
        $host = strtolower(trim(explode(':', explode(',', $hostHeader)[0])[0]));

        $rawBody = file_get_contents('php://input');

        return new self(
            $method,
            $path,
            $host,
            $_GET,
            $_POST,
            $_FILES,
            $_SERVER,
            is_string($rawBody) ? $rawBody : ''
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function host(): string
    {
        return $this->host;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }
        return $this->query[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    public function post(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->post;
        }
        return $this->post[$key] ?? $default;
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function rawBody(): string
    {
        return $this->rawBody;
    }

    public function json(): array
    {
        $decoded = json_decode($this->rawBody, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($this->server[$key]) ? (string) $this->server[$key] : $default;
    }

    public function ip(): string
    {
        $remoteAddr = trim((string) ($this->server['REMOTE_ADDR'] ?? '127.0.0.1'));
        $trustedProxies = config('trusted_proxies', []);

        // Só confia em X-Forwarded-For quando a conexão direta vier de um proxy reverso explicitamente confiável
        if (is_array($trustedProxies) && $trustedProxies !== [] && in_array($remoteAddr, $trustedProxies, true)) {
            $forwarded = (string) ($this->server['HTTP_X_FORWARDED_FOR'] ?? '');
            if ($forwarded !== '') {
                $parts = array_values(array_filter(array_map('trim', explode(',', $forwarded))));
                // Lê da direita para a esquerda ignorando proxies confiáveis para impedir spoofing pelo cliente
                for ($i = count($parts) - 1; $i >= 0; $i--) {
                    $candidate = $parts[$i];
                    if (filter_var($candidate, FILTER_VALIDATE_IP) && !in_array($candidate, $trustedProxies, true)) {
                        return $candidate;
                    }
                }
            }
        }

        return filter_var($remoteAddr, FILTER_VALIDATE_IP) ? $remoteAddr : '127.0.0.1';
    }

    public function userAgent(): string
    {
        return substr((string) ($this->server['HTTP_USER_AGENT'] ?? ''), 0, 250);
    }

    public function wantsJson(): bool
    {
        $accept = (string) ($this->header('Accept') ?? '');
        $xhr = strtolower((string) ($this->header('X-Requested-With') ?? ''));
        return str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest';
    }
}

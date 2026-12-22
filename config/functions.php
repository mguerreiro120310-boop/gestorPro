<?php

declare(strict_types=1);

use App\Core\Session;

if (!function_exists('app_base_path')) {
    /**
     * Detecta automaticamente se o sistema está rodando em subpasta (ex.: /gestorpro no XAMPP).
     */
    function app_base_path(): string
    {
        if (PHP_SAPI === 'cli') {
            return '';
        }
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim(dirname($scriptName), '/');
        if ($dir === '' || $dir === '.' || $dir === '/') {
            return '';
        }
        return $dir;
    }
}

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($val === false || $val === null || $val === '') {
            return $default;
        }
        return $val;
    }
}

if (!function_exists('env_bool')) {
    function env_bool(string $key, bool $default = false): bool
    {
        $val = env($key);
        if ($val === null) {
            return $default;
        }
        return in_array(strtolower((string) $val), ['1', 'true', 'yes', 'on'], true);
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        static $appConfig = null;
        if ($appConfig === null) {
            $appConfig = require __DIR__ . '/app.php';
        }
        $parts = explode('.', $key);
        $cursor = $appConfig;
        foreach ($parts as $part) {
            if (!is_array($cursor) || !array_key_exists($part, $cursor)) {
                return $default;
            }
            $cursor = $cursor[$part];
        }
        return $cursor;
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(Session::csrfToken()) . '">';
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Session::csrfToken();
    }
}

if (!function_exists('money')) {
    function money(float|int|string|null $amount): string
    {
        return 'R$ ' . number_format((float) ($amount ?? 0), 2, ',', '.');
    }
}

if (!function_exists('slugify')) {
    function slugify(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');
        $map = [
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c', 'ñ' => 'n',
        ];
        $text = strtr($text, $map);
        $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
        $text = trim($text, '-');
        return $text !== '' ? $text : 'item-' . bin2hex(random_bytes(3));
    }
}

if (!function_exists('app_encryption_key')) {
    function app_encryption_key(): string
    {
        $keyMaterial = trim((string) config('key', ''));
        if (
            $keyMaterial === '' ||
            str_contains($keyMaterial, 'CHANGE_ME') ||
            strlen($keyMaterial) < 24
        ) {
            throw new RuntimeException('APP_KEY ausente ou insegura. Configure uma chave aleatória forte de 32 bytes no arquivo .env.');
        }

        if (str_starts_with($keyMaterial, 'base64:')) {
            $decoded = base64_decode(substr($keyMaterial, 7), true);
            if (!is_string($decoded) || strlen($decoded) < 24) {
                throw new RuntimeException('APP_KEY em formato base64 inválida ou curta demais (mínimo 24 bytes).');
            }
            return hash('sha256', $decoded, true);
        }

        return hash('sha256', $keyMaterial, true);
    }
}

if (!function_exists('encrypt_secret')) {
    function encrypt_secret(string $plaintext): string
    {
        if ($plaintext === '') {
            return '';
        }
        $key = app_encryption_key();
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false) {
            throw new RuntimeException('Falha ao criptografar credencial.');
        }
        return base64_encode($iv . $tag . $ciphertext);
    }
}

if (!function_exists('decrypt_secret')) {
    function decrypt_secret(?string $encoded): string
    {
        if ($encoded === null || $encoded === '') {
            return '';
        }
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 29) {
            return '';
        }
        $key = app_encryption_key();
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $plain = openssl_decrypt($ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? '' : $plain;
    }
}

if (!function_exists('order_status_meta')) {
    function order_status_meta(string $status): array
    {
        return match ($status) {
            'awaiting_payment' => ['label' => 'Aguardando pagamento', 'badge' => 'badge-warning'],
            'payment_approved' => ['label' => 'Pagamento aprovado', 'badge' => 'badge-success'],
            'preparing' => ['label' => 'Em preparação', 'badge' => 'badge-info'],
            'shipped' => ['label' => 'Enviado', 'badge' => 'badge-primary'],
            'delivered' => ['label' => 'Entregue', 'badge' => 'badge-success'],
            'cancelled' => ['label' => 'Cancelado', 'badge' => 'badge-danger'],
            default => ['label' => ucfirst($status), 'badge' => 'badge-neutral'],
        };
    }
}

if (!function_exists('store_url')) {
    /**
     * Gera URL pública de uma loja respeitando domínio ativo (produção) ou /loja/{slug} (desenvolvimento local).
     */
    function store_url(array $store, string $subPath = ''): string
    {
        $subPath = $subPath === '' ? '' : '/' . ltrim($subPath, '/');
        if (!empty($store['__base_prefix'])) {
            return rtrim((string) $store['__base_prefix'], '/') . $subPath;
        }
        $env = (string) config('env', 'development');
        if ($env === 'production' && !empty($store['primary_domain'])) {
            return 'https://' . $store['primary_domain'] . $subPath;
        }
        return '/loja/' . rawurlencode((string) ($store['slug'] ?? '')) . $subPath;
    }
}

if (!function_exists('is_active_route')) {
    function is_active_route(string $prefix): string
    {
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
        $base = app_base_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        if ($prefix === '/painel' && ($path === '/painel' || $path === '/painel/')) {
            return 'active';
        }
        if ($prefix !== '/painel' && str_starts_with($path, $prefix)) {
            return 'active';
        }
        return '';
    }
}

if (!function_exists('store_customer')) {
    function store_customer(int $storeId): ?array
    {
        $customers = Session::get('store_customers', []);
        if (!is_array($customers) || empty($customers[$storeId])) {
            return null;
        }
        return is_array($customers[$storeId]) ? $customers[$storeId] : null;
    }
}

if (!function_exists('format_date_br')) {
    function format_date_br(?string $dateTime, bool $withTime = true): string
    {
        if (!$dateTime) {
            return '—';
        }
        $ts = strtotime($dateTime);
        if ($ts === false) {
            return $dateTime;
        }
        return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $ts);
    }
}

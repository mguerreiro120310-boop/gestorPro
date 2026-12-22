<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'GestorPro'),
    'slogan' => 'Gestão inteligente para pequenos negócios.',
    'env' => env('APP_ENV', 'development'),
    'debug' => env_bool('APP_DEBUG', false),
    'url' => rtrim((string) env('APP_URL', 'http://localhost:8080'), '/'),
    'base_domain' => strtolower((string) env('APP_BASE_DOMAIN', 'gestorpro.com.br')),
    'key' => (string) env('APP_KEY', ''),
    'timezone' => (string) env('APP_TIMEZONE', 'America/Sao_Paulo'),
    'upload_max_bytes' => ((int) env('UPLOAD_MAX_MB', 5)) * 1024 * 1024,
    'cname_target' => (string) env('PLATFORM_CNAME_TARGET', 'shops.gestorpro.com.br'),
    'server_ip' => (string) env('PLATFORM_SERVER_IP', '203.0.113.10'),
    'dns_check_live' => env_bool('DNS_CHECK_LIVE', true),
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))),
    'internal_tls_token' => (string) env('INTERNAL_TLS_TOKEN', ''),
    'session' => [
        'name' => (string) env('SESSION_NAME', 'gestorpro_sid'),
        'lifetime' => (int) env('SESSION_LIFETIME', 7200),
        'secure' => env_bool('SESSION_SECURE', false),
        'samesite' => (string) env('SESSION_SAMESITE', 'Lax'),
    ],
];

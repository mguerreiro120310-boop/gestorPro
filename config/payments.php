<?php

declare(strict_types=1);

return [
    'default' => 'mercadopago',
    'mercadopago' => [
        'api_base' => 'https://api.mercadopago.com',
        'access_token' => (string) env('MERCADOPAGO_ACCESS_TOKEN', ''),
        'public_key' => (string) env('MERCADOPAGO_PUBLIC_KEY', ''),
        'webhook_secret' => (string) env('MERCADOPAGO_WEBHOOK_SECRET', ''),
    ],
];

<?php

declare(strict_types=1);

/**
 * Router para o servidor embutido do PHP (desenvolvimento local):
 * php -S 127.0.0.1:8080 router.php
 */

$uri = urldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
$file = __DIR__ . $uri;

// Bloqueia acesso direto a pastas privadas e arquivos ocultos (.env, .htaccess, config/, includes/, etc.)
if (
    preg_match('#^/(config|includes|telas|database|storage|deploy)(/|$)#i', $uri) ||
    preg_match('#/\.#', $uri) ||
    (str_starts_with($uri, '/uploads/') && str_ends_with(strtolower($uri), '.php'))
) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

if ($uri !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';

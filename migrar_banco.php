<?php

declare(strict_types=1);

/**
 * Script CLI para criar o banco, executar migrations e seeds do GestorPro.
 * Uso: php migrar_banco.php [--demo]
 */

$projectRoot = __DIR__;

require_once __DIR__ . '/includes/Env.php';
require_once __DIR__ . '/config/functions.php';

App\Core\Env::load($projectRoot . '/.env');

$config = require __DIR__ . '/config/database.php';

$host = $config['host'];
$port = $config['port'];
$dbName = $config['database'];
$user = $config['username'];
$pass = $config['password'];
$charset = $config['charset'];

echo "=== GestorPro Database Migrator ===\n";

try {
    $pdoServer = new PDO(
        "mysql:host={$host};port={$port};charset={$charset}",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $safeDb = str_replace('`', '', $dbName);
    $pdoServer->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "[OK] Banco de dados `{$safeDb}` pronto.\n";

    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$safeDb};charset={$charset}",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS schema_migrations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            migration VARCHAR(190) NOT NULL UNIQUE,
            executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $executed = $pdo->query("SELECT migration FROM schema_migrations")->fetchAll(PDO::FETCH_COLUMN);

    $migrations = glob($projectRoot . '/database/[0-9]*.sql');
    sort($migrations);

    foreach ($migrations as $file) {
        $name = basename($file);
        if (in_array($name, $executed, true)) {
            echo "[SKIP] Migration já executada: {$name}\n";
            continue;
        }
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException("Falha ao ler {$file}");
        }
        $pdo->exec($sql);
        $stmt = $pdo->prepare("INSERT INTO schema_migrations (migration) VALUES (:m)");
        $stmt->execute(['m' => $name]);
        echo "[OK] Migration aplicada: {$name}\n";
    }

    $seeds = glob($projectRoot . '/database/seed_*.sql');
    sort($seeds);
    foreach ($seeds as $file) {
        $name = basename($file);
        $sql = file_get_contents($file);
        if ($sql !== false && trim($sql) !== '') {
            $pdo->exec($sql);
            echo "[OK] Seed aplicado: {$name}\n";
        }
    }

    if (in_array('--demo', $argv ?? [], true)) {
        seedDemoMerchant($pdo);
    }

    echo "=== Concluído com sucesso! ===\n";
} catch (Throwable $e) {
    fwrite(STDERR, "[ERRO] " . $e->getMessage() . "\n");
    exit(1);
}

function seedDemoMerchant(PDO $pdo): void
{
    $existing = $pdo->prepare("SELECT id FROM users WHERE email = :email");
    $existing->execute(['email' => 'demo@gestorpro.com.br']);
    $row = $existing->fetch();
    if ($row) {
        $pdo->prepare("UPDATE users SET is_platform_admin = 1 WHERE id = :id")->execute(['id' => (int) $row['id']]);
        $pdo->exec("UPDATE store_settings ss INNER JOIN stores s ON s.id = ss.store_id SET ss.pix_key = COALESCE(NULLIF(ss.pix_key, ''), 'contato@auracasa.com.br'), ss.pix_beneficiary_name = COALESCE(NULLIF(ss.pix_beneficiary_name, ''), 'AURA CASA ESTILO'), ss.pix_city = COALESCE(NULLIF(ss.pix_city, ''), 'SAO PAULO') WHERE s.slug = 'aura-casa'");
        echo "[SKIP] Loja de demonstração já existe (demo@gestorpro.com.br — admin da plataforma e Chave Pix demo habilitados).\n";
        return;
    }

    $baseDomain = strtolower((string) env('APP_BASE_DOMAIN', 'gestorpro.com.br'));

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            INSERT INTO users (full_name, email, phone, password_hash, email_verified_at, is_platform_admin, status)
            VALUES (:name, :email, :phone, :hash, NOW(), 1, 'active')
        ");
        $stmt->execute([
            'name' => 'Marina Oliveira',
            'email' => 'demo@gestorpro.com.br',
            'phone' => '(11) 98765-4321',
            'hash' => password_hash('Gestor@123', PASSWORD_DEFAULT),
        ]);
        $userId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare("
            INSERT INTO companies (owner_user_id, name, phone, email, status)
            VALUES (:owner, :name, :phone, :email, 'active')
        ");
        $stmt->execute([
            'owner' => $userId,
            'name' => 'Atelier Aura Comércio Ltda',
            'phone' => '(11) 98765-4321',
            'email' => 'demo@gestorpro.com.br',
        ]);
        $companyId = (int) $pdo->lastInsertId();

        $planId = (int) $pdo->query("SELECT id FROM plans WHERE slug = 'profissional' LIMIT 1")->fetchColumn();
        $stmt = $pdo->prepare("
            INSERT INTO subscriptions (company_id, plan_id, status, billing_cycle, amount, current_period_start, current_period_end)
            VALUES (:company, :plan, 'active', 'monthly', 79.90, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY))
        ");
        $stmt->execute(['company' => $companyId, 'plan' => $planId]);

        $stmt = $pdo->prepare("
            INSERT INTO stores (company_id, name, slug, onboarding_completed, status)
            VALUES (:company, 'Aura Casa & Estilo', 'aura-casa', 1, 'active')
        ");
        $stmt->execute(['company' => $companyId]);
        $storeId = (int) $pdo->lastInsertId();

        $pdo->prepare("INSERT INTO store_members (store_id, user_id, role) VALUES (:s, :u, 'owner')")
            ->execute(['s' => $storeId, 'u' => $userId]);

        $pdo->prepare("
            INSERT INTO domains (store_id, domain, type, is_primary, verification_token, txt_verified, dns_pointed, ssl_status, status, verified_at)
            VALUES (:s, :d, 'subdomain', 1, :t, 1, 1, 'active', 'active', NOW())
        ")->execute([
            's' => $storeId,
            'd' => "aura-casa.{$baseDomain}",
            't' => bin2hex(random_bytes(16)),
        ]);

        $pdo->prepare("
            INSERT INTO store_settings (
                store_id, banner_title, banner_subtitle, banner_cta_text,
                primary_color, secondary_color, store_description,
                contact_email, contact_phone, whatsapp, instagram, address
            ) VALUES (
                :s,
                'Design minimalista para transformar cada ambiente',
                'Peças autorais de decoração, iluminação e utilidades selecionadas com entrega para todo o Brasil.',
                'Explorar catálogo',
                '#2563EB', '#14233B',
                'Loja oficial Aura Casa & Estilo — curadoria de design contemporâneo e itens essenciais para sua casa.',
                'contato@auracasa.com.br', '(11) 98765-4321', '5511987654321', '@auracasaestilo',
                'Rua Augusta, 1420 - Consolação, São Paulo - SP'
            )
        ")->execute(['s' => $storeId]);

        // Shipping methods
        $shipStmt = $pdo->prepare("
            INSERT INTO shipping_methods (store_id, type, name, description, price, free_above_amount, estimated_days, is_active)
            VALUES (:s, :type, :name, :desc, :price, :free_above, :days, 1)
        ");
        $shipStmt->execute(['s' => $storeId, 'type' => 'pickup', 'name' => 'Retirada na loja', 'desc' => 'Retire gratuitamente em nosso showroom em São Paulo.', 'price' => 0.00, 'free_above' => null, 'days' => 'Pronto em 1 dia útil']);
        $shipStmt->execute(['s' => $storeId, 'type' => 'fixed', 'name' => 'Entrega Padrão Brasil', 'desc' => 'Envio rastreado para todo o território nacional.', 'price' => 19.90, 'free_above' => null, 'days' => '3 a 7 dias úteis']);
        $shipStmt->execute(['s' => $storeId, 'type' => 'free_above', 'name' => 'Frete Grátis (pedidos acima de R$ 250)', 'desc' => 'Frete gratuito automático para compras a partir de R$ 250,00.', 'price' => 24.90, 'free_above' => 250.00, 'days' => '3 a 6 dias úteis']);

        // Categories
        $categories = [
            ['Decoração', 'decoracao', 'Vasos, esculturas e peças decorativas para salas e escritórios.', 1],
            ['Iluminação', 'iluminacao', 'Luminárias de mesa, pendentes e abajures de design moderno.', 2],
            ['Mesa Posta', 'mesa-posta', 'Cerâmicas artesanais, jogos americanos e taças.', 3],
            ['Organização', 'organizacao', 'Cestos, bandejas e organizadores minimalistas.', 4],
        ];
        $catIds = [];
        $catStmt = $pdo->prepare("INSERT INTO categories (store_id, name, slug, description, sort_order, is_active) VALUES (:s, :n, :sl, :d, :o, 1)");
        foreach ($categories as $c) {
            $catStmt->execute(['s' => $storeId, 'n' => $c[0], 'sl' => $c[1], 'd' => $c[2], 'o' => $c[3]]);
            $catIds[$c[1]] = (int) $pdo->lastInsertId();
        }

        // Products
        $products = [
            ['decoracao', 'Vaso Cerâmica Nórdica Fosco', 'vaso-ceramica-nordica-fosco', 'Vaso artesanal em cerâmica de alta temperatura com acabamento acetinado fosco. Ideal para folhagens secas ou arranjos frescos.', 129.90, 99.90, 'AUR-VAS-001', 24, 5, 1],
            ['iluminacao', 'Luminária de Mesa Arco LED', 'luminaria-mesa-arco-led', 'Luminária em alumínio escovado com luz quente 3000K dimerizável por toque. Perfeita para home office e criado-mudo.', 289.00, 249.00, 'AUR-LUM-002', 14, 4, 1],
            ['mesa-posta', 'Jogo de 4 Canecas Stoneware', 'jogo-4-canecas-stoneware', 'Conjunto de quatro canecas em grés esmaltado artesanalmente, 320ml cada. Vai ao micro-ondas e lava-louças.', 164.00, null, 'AUR-MES-003', 18, 5, 1],
            ['organizacao', 'Bandeja Organizadora em Bambu', 'bandeja-organizadora-bambu', 'Bandeja multifuncional em bambu sustentável com acabamento impermeabilizado. Ideal para cantinho do café ou lavabo.', 89.90, 74.90, 'AUR-ORG-004', 32, 6, 1],
            ['decoracao', 'Escultura Abstrata Minimalista', 'escultura-abstrata-minimalista', 'Peça decorativa escultural em resina mineral com textura pedra natural. Destaque elegante para estantes e aparadores.', 149.90, null, 'AUR-DEC-005', 3, 5, 0],
            ['iluminacao', 'Pendente Minimalista Vidro Opalino', 'pendente-minimalista-vidro-opalino', 'Luminária pendente com globo em vidro leitoso fosco e cabo regulável de 1,5m. Iluminação suave e acolhedora.', 319.90, 279.90, 'AUR-LUM-006', 9, 3, 0],
        ];
        $prodStmt = $pdo->prepare("
            INSERT INTO products (store_id, category_id, name, slug, description, price, promo_price, sku, stock_quantity, low_stock_threshold, is_featured, status)
            VALUES (:s, :cat, :n, :sl, :d, :p, :pp, :sku, :qty, :low, :feat, 'active')
        ");
        $movStmt = $pdo->prepare("
            INSERT INTO inventory_movements (store_id, product_id, user_id, type, quantity_change, previous_quantity, new_quantity, reason)
            VALUES (:s, :p, :u, 'in', :qty, 0, :qty, 'Estoque inicial do produto')
        ");
        foreach ($products as $pr) {
            $prodStmt->execute([
                's' => $storeId,
                'cat' => $catIds[$pr[0]],
                'n' => $pr[1],
                'sl' => $pr[2],
                'd' => $pr[3],
                'p' => $pr[4],
                'pp' => $pr[5],
                'sku' => $pr[6],
                'qty' => $pr[7],
                'low' => $pr[8],
                'feat' => $pr[9],
            ]);
            $prodId = (int) $pdo->lastInsertId();
            $movStmt->execute(['s' => $storeId, 'p' => $prodId, 'u' => $userId, 'qty' => $pr[7]]);
        }

        // Coupon
        $pdo->prepare("
            INSERT INTO coupons (store_id, code, type, value, min_order_amount, max_uses, is_active)
            VALUES (:s, 'BEMVINDO10', 'percent', 10.00, 100.00, 200, 1)
        ")->execute(['s' => $storeId]);

        $pdo->commit();
        echo "[OK] Loja demo criada! Login: demo@gestorpro.com.br | Senha: Gestor@123 | Slug: aura-casa\n";
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ProductRepository
{
    public function countForStore(int $storeId): int
    {
        $stmt = Database::connection()->prepare("SELECT COUNT(*) FROM products WHERE store_id = :s");
        $stmt->execute(['s' => $storeId]);
        return (int) $stmt->fetchColumn();
    }

    public function listForStore(int $storeId, array $filters = [], int $page = 1, int $perPage = 16): array
    {
        $where = ['p.store_id = :store_id'];
        $params = ['store_id' => $storeId];

        if (!empty($filters['only_active'])) {
            $where[] = "p.status = 'active'";
        } elseif (!empty($filters['status']) && in_array($filters['status'], ['active', 'inactive', 'draft'], true)) {
            $where[] = 'p.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = :category_id';
            $params['category_id'] = (int) $filters['category_id'];
        }

        if (!empty($filters['category_slug'])) {
            $where[] = 'c.slug = :category_slug';
            $params['category_slug'] = (string) $filters['category_slug'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(p.name LIKE :q OR p.sku LIKE :q2 OR p.description LIKE :q3)';
            $term = '%' . trim((string) $filters['search']) . '%';
            $params['q'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        if (!empty($filters['featured'])) {
            $where[] = 'p.is_featured = 1';
        }

        if (!empty($filters['on_sale'])) {
            $where[] = 'p.promo_price IS NOT NULL AND p.promo_price > 0 AND p.promo_price < p.price';
        }

        if (!empty($filters['low_stock'])) {
            $where[] = 'p.stock_quantity <= p.low_stock_threshold';
        }

        $whereSql = implode(' AND ', $where);

        $orderBy = match ($filters['sort'] ?? 'newest') {
            'price_asc' => 'COALESCE(NULLIF(p.promo_price, 0), p.price) ASC, p.id DESC',
            'price_desc' => 'COALESCE(NULLIF(p.promo_price, 0), p.price) DESC, p.id DESC',
            'name_asc' => 'p.name ASC',
            'stock_asc' => 'p.stock_quantity ASC, p.name ASC',
            default => 'p.created_at DESC, p.id DESC',
        };

        $pdo = Database::connection();

        $countStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id AND c.store_id = p.store_id
            WHERE {$whereSql}
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $pdo->prepare("
            SELECT p.*,
                   c.name AS category_name,
                   c.slug AS category_slug,
                   (SELECT pi.file_path FROM product_images pi WHERE pi.product_id = p.id AND pi.store_id = p.store_id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1) AS primary_image
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id AND c.store_id = p.store_id
            WHERE {$whereSql}
            ORDER BY {$orderBy}
            LIMIT :limit OFFSET :offset
        ");
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public function findForStore(int $id, int $storeId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id AND c.store_id = p.store_id
            WHERE p.id = :id AND p.store_id = :store_id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id, 'store_id' => $storeId]);
        $product = $stmt->fetch();
        if (!$product) {
            return null;
        }
        $product['images'] = $this->getImages($id, $storeId);
        return $product;
    }

    public function findBySlugForStore(string $slug, int $storeId, bool $onlyActive = true): ?array
    {
        $activeSql = $onlyActive ? "AND p.status = 'active'" : '';
        $stmt = Database::connection()->prepare("
            SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id AND c.store_id = p.store_id
            WHERE p.slug = :slug AND p.store_id = :store_id {$activeSql}
            LIMIT 1
        ");
        $stmt->execute(['slug' => $slug, 'store_id' => $storeId]);
        $product = $stmt->fetch();
        if (!$product) {
            return null;
        }
        $product['images'] = $this->getImages((int) $product['id'], $storeId);
        return $product;
    }

    public function getImages(int $productId, int $storeId): array
    {
        $stmt = Database::connection()->prepare("
            SELECT * FROM product_images
            WHERE product_id = :pid AND store_id = :sid
            ORDER BY is_primary DESC, sort_order ASC, id ASC
        ");
        $stmt->execute(['pid' => $productId, 'sid' => $storeId]);
        return $stmt->fetchAll();
    }

    public function create(int $storeId, array $data): int
    {
        $slug = $this->uniqueSlug($storeId, slugify((string) $data['name']));
        $stmt = Database::connection()->prepare("
            INSERT INTO products (
                store_id, category_id, name, slug, description, price, promo_price,
                sku, barcode, stock_quantity, low_stock_threshold,
                weight_kg, width_cm, height_cm, length_cm, is_featured, status
            ) VALUES (
                :store_id, :category_id, :name, :slug, :description, :price, :promo_price,
                :sku, :barcode, :stock_quantity, :low_stock_threshold,
                :weight_kg, :width_cm, :height_cm, :length_cm, :is_featured, :status
            )
        ");
        $stmt->execute([
            'store_id' => $storeId,
            'category_id' => !empty($data['category_id']) ? (int) $data['category_id'] : null,
            'name' => trim((string) $data['name']),
            'slug' => $slug,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'price' => (float) $data['price'],
            'promo_price' => isset($data['promo_price']) && $data['promo_price'] !== '' && (float) $data['promo_price'] > 0
                ? (float) $data['promo_price']
                : null,
            'sku' => trim((string) ($data['sku'] ?? '')) ?: null,
            'barcode' => trim((string) ($data['barcode'] ?? '')) ?: null,
            'stock_quantity' => max(0, (int) ($data['stock_quantity'] ?? 0)),
            'low_stock_threshold' => max(0, (int) ($data['low_stock_threshold'] ?? 5)),
            'weight_kg' => ($data['weight_kg'] ?? '') !== '' ? (float) $data['weight_kg'] : null,
            'width_cm' => ($data['width_cm'] ?? '') !== '' ? (float) $data['width_cm'] : null,
            'height_cm' => ($data['height_cm'] ?? '') !== '' ? (float) $data['height_cm'] : null,
            'length_cm' => ($data['length_cm'] ?? '') !== '' ? (float) $data['length_cm'] : null,
            'is_featured' => !empty($data['is_featured']) ? 1 : 0,
            'status' => in_array($data['status'] ?? 'active', ['active', 'inactive', 'draft'], true) ? $data['status'] : 'active',
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function update(int $id, int $storeId, array $data): void
    {
        $slug = $this->uniqueSlug($storeId, slugify((string) $data['name']), $id);
        $stmt = Database::connection()->prepare("
            UPDATE products
            SET category_id = :category_id,
                name = :name,
                slug = :slug,
                description = :description,
                price = :price,
                promo_price = :promo_price,
                sku = :sku,
                barcode = :barcode,
                low_stock_threshold = :low_stock_threshold,
                weight_kg = :weight_kg,
                width_cm = :width_cm,
                height_cm = :height_cm,
                length_cm = :length_cm,
                is_featured = :is_featured,
                status = :status
            WHERE id = :id AND store_id = :store_id
        ");
        $stmt->execute([
            'category_id' => !empty($data['category_id']) ? (int) $data['category_id'] : null,
            'name' => trim((string) $data['name']),
            'slug' => $slug,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'price' => (float) $data['price'],
            'promo_price' => isset($data['promo_price']) && $data['promo_price'] !== '' && (float) $data['promo_price'] > 0
                ? (float) $data['promo_price']
                : null,
            'sku' => trim((string) ($data['sku'] ?? '')) ?: null,
            'barcode' => trim((string) ($data['barcode'] ?? '')) ?: null,
            'low_stock_threshold' => max(0, (int) ($data['low_stock_threshold'] ?? 5)),
            'weight_kg' => ($data['weight_kg'] ?? '') !== '' ? (float) $data['weight_kg'] : null,
            'width_cm' => ($data['width_cm'] ?? '') !== '' ? (float) $data['width_cm'] : null,
            'height_cm' => ($data['height_cm'] ?? '') !== '' ? (float) $data['height_cm'] : null,
            'length_cm' => ($data['length_cm'] ?? '') !== '' ? (float) $data['length_cm'] : null,
            'is_featured' => !empty($data['is_featured']) ? 1 : 0,
            'status' => in_array($data['status'] ?? 'active', ['active', 'inactive', 'draft'], true) ? $data['status'] : 'active',
            'id' => $id,
            'store_id' => $storeId,
        ]);
    }

    public function toggleStatus(int $id, int $storeId): ?string
    {
        $product = $this->findForStore($id, $storeId);
        if ($product === null) {
            return null;
        }
        $next = $product['status'] === 'active' ? 'inactive' : 'active';
        $stmt = Database::connection()->prepare("UPDATE products SET status = :st WHERE id = :id AND store_id = :s");
        $stmt->execute(['st' => $next, 'id' => $id, 's' => $storeId]);
        return $next;
    }

    public function deleteForStore(int $id, int $storeId): array
    {
        $images = $this->getImages($id, $storeId);
        $stmt = Database::connection()->prepare("DELETE FROM products WHERE id = :id AND store_id = :s");
        $stmt->execute(['id' => $id, 's' => $storeId]);
        return $stmt->rowCount() > 0 ? $images : [];
    }

    public function addImage(int $storeId, int $productId, string $filePath, ?string $altText = null, bool $isPrimary = false): int
    {
        $pdo = Database::connection();
        if ($isPrimary) {
            $pdo->prepare("UPDATE product_images SET is_primary = 0 WHERE product_id = :pid AND store_id = :sid")
                ->execute(['pid' => $productId, 'sid' => $storeId]);
        }
        $stmt = $pdo->prepare("
            INSERT INTO product_images (store_id, product_id, file_path, alt_text, is_primary)
            VALUES (:sid, :pid, :path, :alt, :prim)
        ");
        $stmt->execute([
            'sid' => $storeId,
            'pid' => $productId,
            'path' => $filePath,
            'alt' => $altText,
            'prim' => $isPrimary ? 1 : 0,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function setPrimaryImage(int $imageId, int $productId, int $storeId): void
    {
        $pdo = Database::connection();
        $pdo->prepare("UPDATE product_images SET is_primary = 0 WHERE product_id = :pid AND store_id = :sid")
            ->execute(['pid' => $productId, 'sid' => $storeId]);
        $pdo->prepare("UPDATE product_images SET is_primary = 1 WHERE id = :id AND product_id = :pid AND store_id = :sid")
            ->execute(['id' => $imageId, 'pid' => $productId, 'sid' => $storeId]);
    }

    public function deleteImage(int $imageId, int $productId, int $storeId): ?string
    {
        $stmt = Database::connection()->prepare("
            SELECT file_path FROM product_images WHERE id = :id AND product_id = :pid AND store_id = :sid LIMIT 1
        ");
        $stmt->execute(['id' => $imageId, 'pid' => $productId, 'sid' => $storeId]);
        $path = $stmt->fetchColumn();
        if (!$path) {
            return null;
        }
        Database::connection()->prepare("
            DELETE FROM product_images WHERE id = :id AND product_id = :pid AND store_id = :sid
        ")->execute(['id' => $imageId, 'pid' => $productId, 'sid' => $storeId]);
        return (string) $path;
    }

    public static function effectivePrice(array $product): float
    {
        $promo = isset($product['promo_price']) ? (float) $product['promo_price'] : 0.0;
        $price = (float) ($product['price'] ?? 0.0);
        return ($promo > 0 && $promo < $price) ? $promo : $price;
    }

    private function uniqueSlug(int $storeId, string $baseSlug, ?int $ignoreId = null): string
    {
        $slug = $baseSlug;
        $i = 1;
        while (true) {
            $sql = "SELECT id FROM products WHERE store_id = :s AND slug = :slug";
            $params = ['s' => $storeId, 'slug' => $slug];
            if ($ignoreId !== null) {
                $sql .= " AND id != :ignore";
                $params['ignore'] = $ignoreId;
            }
            $stmt = Database::connection()->prepare($sql . " LIMIT 1");
            $stmt->execute($params);
            if (!$stmt->fetch()) {
                return $slug;
            }
            $slug = $baseSlug . '-' . $i++;
        }
    }
}

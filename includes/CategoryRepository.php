<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class CategoryRepository
{
    public function listForStore(int $storeId, bool $onlyActive = false): array
    {
        $where = $onlyActive ? 'AND c.is_active = 1' : '';
        $stmt = Database::connection()->prepare("
            SELECT c.*,
                   (SELECT COUNT(*) FROM products p WHERE p.store_id = c.store_id AND p.category_id = c.id) AS product_count
            FROM categories c
            WHERE c.store_id = :store_id {$where}
            ORDER BY c.sort_order ASC, c.name ASC
        ");
        $stmt->execute(['store_id' => $storeId]);
        return $stmt->fetchAll();
    }

    public function findForStore(int $id, int $storeId): ?array
    {
        $stmt = Database::connection()->prepare("
            SELECT c.*,
                   (SELECT COUNT(*) FROM products p WHERE p.store_id = c.store_id AND p.category_id = c.id) AS product_count
            FROM categories c
            WHERE c.id = :id AND c.store_id = :store_id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id, 'store_id' => $storeId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(int $storeId, array $data): int
    {
        $slug = $this->uniqueSlug($storeId, slugify((string) $data['name']));
        $stmt = Database::connection()->prepare("
            INSERT INTO categories (store_id, name, slug, description, sort_order, is_active)
            VALUES (:store_id, :name, :slug, :description, :sort_order, :is_active)
        ");
        $stmt->execute([
            'store_id' => $storeId,
            'name' => trim((string) $data['name']),
            'slug' => $slug,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function update(int $id, int $storeId, array $data): void
    {
        $slug = $this->uniqueSlug($storeId, slugify((string) $data['name']), $id);
        $stmt = Database::connection()->prepare("
            UPDATE categories
            SET name = :name, slug = :slug, description = :description, sort_order = :sort_order, is_active = :is_active
            WHERE id = :id AND store_id = :store_id
        ");
        $stmt->execute([
            'name' => trim((string) $data['name']),
            'slug' => $slug,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => isset($data['is_active']) ? (int) (bool) $data['is_active'] : 1,
            'id' => $id,
            'store_id' => $storeId,
        ]);
    }

    public function reassignProductsAndDelete(int $id, int $storeId, ?int $targetCategoryId = null): bool
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            if ($targetCategoryId !== null && $targetCategoryId > 0) {
                $check = $this->findForStore($targetCategoryId, $storeId);
                if ($check === null || $targetCategoryId === $id) {
                    throw new \InvalidArgumentException('Categoria de destino inválida.');
                }
                $pdo->prepare("
                    UPDATE products SET category_id = :target
                    WHERE store_id = :store_id AND category_id = :id
                ")->execute(['target' => $targetCategoryId, 'store_id' => $storeId, 'id' => $id]);
            } else {
                $pdo->prepare("
                    UPDATE products SET category_id = NULL
                    WHERE store_id = :store_id AND category_id = :id
                ")->execute(['store_id' => $storeId, 'id' => $id]);
            }

            $del = $pdo->prepare("DELETE FROM categories WHERE id = :id AND store_id = :store_id");
            $del->execute(['id' => $id, 'store_id' => $storeId]);
            $deleted = $del->rowCount() > 0;
            $pdo->commit();
            return $deleted;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private function uniqueSlug(int $storeId, string $baseSlug, ?int $ignoreId = null): string
    {
        $slug = $baseSlug;
        $i = 1;
        while (true) {
            $sql = "SELECT id FROM categories WHERE store_id = :s AND slug = :slug";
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

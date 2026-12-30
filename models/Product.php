<?php
declare(strict_types=1);

final class Product
{
    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.*, b.name AS brand_name, b.slug AS brand_slug, c.name AS category_name, c.slug AS category_slug
             FROM products p
             LEFT JOIN brands b ON b.id = p.brand_id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.slug = ? AND p.is_visible = 1 LIMIT 1'
        );
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.*, b.name AS brand_name, c.name AS category_name
             FROM products p
             LEFT JOIN brands b ON b.id = p.brand_id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function variants(int $productId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM product_variants WHERE product_id = ? AND is_active = 1 ORDER BY is_default DESC, id ASC'
        );
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    public static function images(int $productId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute([$productId]);
        return $stmt->fetchAll();
    }

    public static function related(int $categoryId, int $excludeId, int $limit = 4): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.*, b.name AS brand_name FROM products p
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE p.category_id = ? AND p.id != ? AND p.is_visible = 1
             ORDER BY p.sold_count DESC LIMIT ?'
        );
        $stmt->bindValue(1, $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(2, $excludeId, PDO::PARAM_INT);
        $stmt->bindValue(3, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function query(array $filters = [], int $page = 1, int $perPage = 12): array
    {
        $where = ['p.is_visible = 1'];
        $params = [];

        if (!empty($filters['category_ids']) && is_array($filters['category_ids'])) {
            $ids = array_values(array_unique(array_filter(array_map('intval', $filters['category_ids']))));
            if ($ids) {
                $in = implode(',', array_fill(0, count($ids), '?'));
                $where[] = "p.category_id IN ($in)";
                $params = array_merge($params, $ids);
            }
        } elseif (!empty($filters['category_id'])) {
            // Parent categories include their children (products live on child cats)
            $ids = Category::childrenIds((int) $filters['category_id']);
            if (count($ids) > 1) {
                $in = implode(',', array_fill(0, count($ids), '?'));
                $where[] = "p.category_id IN ($in)";
                $params = array_merge($params, $ids);
            } else {
                $where[] = 'p.category_id = ?';
                $params[] = (int) $filters['category_id'];
            }
        }
        if (!empty($filters['brand_id'])) {
            $where[] = 'p.brand_id = ?';
            $params[] = (int) $filters['brand_id'];
        }
        if (!empty($filters['brand_ids']) && is_array($filters['brand_ids'])) {
            $ids = array_map('intval', $filters['brand_ids']);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $where[] = "p.brand_id IN ($in)";
            $params = array_merge($params, $ids);
        }
        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $where[] = 'COALESCE(NULLIF(p.sale_price,0), p.regular_price) >= ?';
            $params[] = (float) $filters['min_price'];
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $where[] = 'COALESCE(NULLIF(p.sale_price,0), p.regular_price) <= ?';
            $params[] = (float) $filters['max_price'];
        }
        if (!empty($filters['in_stock'])) {
            $where[] = 'p.stock > 0';
        }
        if (!empty($filters['on_sale'])) {
            $where[] = 'p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.regular_price';
        }
        if (!empty($filters['featured'])) {
            $where[] = 'p.is_featured = 1';
        }
        if (!empty($filters['bestseller'])) {
            $where[] = 'p.is_bestseller = 1';
        }
        if (!empty($filters['deal'])) {
            $where[] = 'p.is_deal = 1';
        }
        if (!empty($filters['q'])) {
            $where[] = '(p.name LIKE ? OR p.short_description LIKE ? OR b.name LIKE ?)';
            $q = '%' . $filters['q'] . '%';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        $order = match ($filters['sort'] ?? 'popularity') {
            'latest' => 'p.created_at DESC',
            'price_asc' => 'active_price ASC',
            'price_desc' => 'active_price DESC',
            'rating' => 'p.rating_avg DESC',
            default => 'p.sold_count DESC, p.rating_avg DESC',
        };

        $whereSql = implode(' AND ', $where);
        $pdo = Database::connection();

        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM products p LEFT JOIN brands b ON b.id = p.brand_id WHERE $whereSql"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT p.*, b.name AS brand_name,
                COALESCE(NULLIF(p.sale_price,0), p.regular_price) AS active_price
                FROM products p
                LEFT JOIN brands b ON b.id = p.brand_id
                WHERE $whereSql
                ORDER BY $order
                LIMIT $perPage OFFSET $offset";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => (int) ceil($total / max(1, $perPage)),
        ];
    }

    public static function byFlag(string $flag, int $limit = 8): array
    {
        $column = match ($flag) {
            'featured' => 'is_featured',
            'bestseller' => 'is_bestseller',
            'new' => 'is_new',
            'deal' => 'is_deal',
            default => 'is_featured',
        };
        $stmt = Database::connection()->prepare(
            "SELECT p.*, b.name AS brand_name FROM products p
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE p.$column = 1 AND p.is_visible = 1
             ORDER BY p.sold_count DESC LIMIT ?"
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function byCategorySlug(string $slug, int $limit = 8): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.*, b.name AS brand_name FROM products p
             LEFT JOIN brands b ON b.id = p.brand_id
             INNER JOIN categories c ON c.id = p.category_id
             WHERE c.slug = ? AND p.is_visible = 1
             ORDER BY p.is_bestseller DESC, p.sold_count DESC LIMIT ?'
        );
        $stmt->bindValue(1, $slug);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

<?php
declare(strict_types=1);

final class Category
{
    public static function allParents(bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM categories WHERE parent_id IS NULL';
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }
        $sql .= ' ORDER BY sort_order ASC, name ASC';
        return Database::connection()->query($sql)->fetchAll();
    }

    public static function tree(): array
    {
        $parents = self::allParents();
        $stmt = Database::connection()->query(
            'SELECT * FROM categories WHERE parent_id IS NOT NULL AND is_active = 1 ORDER BY sort_order ASC, name ASC'
        );
        $children = $stmt->fetchAll();
        $grouped = [];
        foreach ($children as $child) {
            $grouped[(int) $child['parent_id']][] = $child;
        }
        foreach ($parents as &$parent) {
            $parent['children'] = $grouped[(int) $parent['id']] ?? [];
        }
        return $parents;
    }

    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM categories WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function childrenIds(int $parentId): array
    {
        $stmt = Database::connection()->prepare('SELECT id FROM categories WHERE parent_id = ? AND is_active = 1');
        $stmt->execute([$parentId]);
        $ids = array_map('intval', array_column($stmt->fetchAll(), 'id'));
        $ids[] = $parentId;
        return $ids;
    }

    public static function featuredCards(int $limit = 12): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM categories
             WHERE is_active = 1 AND show_on_home = 1
             ORDER BY sort_order ASC, name ASC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
        if ($rows) {
            return $rows;
        }

        // Fallback if admin flags are empty
        $stmt = Database::connection()->prepare(
            "SELECT * FROM categories WHERE is_active = 1
             AND slug IN ('whey-protein','creatine','pre-workout','bcaa','fat-burner','multivitamins','weight-gainer','shaker-bottles')
             ORDER BY FIELD(slug,'whey-protein','creatine','pre-workout','bcaa','fat-burner','multivitamins','weight-gainer','shaker-bottles')
             LIMIT ?"
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function heroNav(int $limit = 8): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM categories
             WHERE is_active = 1 AND show_in_hero = 1
             ORDER BY sort_order ASC, name ASC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function homeSections(int $limit = 8): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM categories
             WHERE is_active = 1 AND show_as_section = 1
             ORDER BY sort_order ASC, name ASC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

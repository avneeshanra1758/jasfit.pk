<?php
declare(strict_types=1);

final class Wishlist
{
    public static function toggle(int $customerId, int $productId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT id FROM wishlists WHERE customer_id = ? AND product_id = ?');
        $stmt->execute([$customerId, $productId]);
        $id = $stmt->fetchColumn();
        if ($id) {
            $pdo->prepare('DELETE FROM wishlists WHERE id = ?')->execute([$id]);
            return ['success' => true, 'active' => false, 'message' => 'Removed from wishlist.'];
        }
        $pdo->prepare('INSERT INTO wishlists (customer_id, product_id) VALUES (?, ?)')->execute([$customerId, $productId]);
        return ['success' => true, 'active' => true, 'message' => 'Added to wishlist.'];
    }

    public static function forCustomer(int $customerId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT p.*, b.name AS brand_name, w.created_at AS wishlisted_at
             FROM wishlists w
             JOIN products p ON p.id = w.product_id
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE w.customer_id = ?
             ORDER BY w.created_at DESC'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public static function ids(int $customerId): array
    {
        $stmt = Database::connection()->prepare('SELECT product_id FROM wishlists WHERE customer_id = ?');
        $stmt->execute([$customerId]);
        return array_map('intval', array_column($stmt->fetchAll(), 'product_id'));
    }
}

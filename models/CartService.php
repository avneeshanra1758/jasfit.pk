<?php
declare(strict_types=1);

final class CartService
{
    public static function cartId(): int
    {
        $pdo = Database::connection();
        $customer = current_customer();
        if ($customer) {
            $stmt = $pdo->prepare('SELECT id FROM carts WHERE customer_id = ? LIMIT 1');
            $stmt->execute([(int) $customer['id']]);
            $id = $stmt->fetchColumn();
            if ($id) {
                return (int) $id;
            }
            $pdo->prepare('INSERT INTO carts (customer_id, session_id) VALUES (?, ?)')
                ->execute([(int) $customer['id'], session_id()]);
            return (int) $pdo->lastInsertId();
        }

        $stmt = $pdo->prepare('SELECT id FROM carts WHERE session_id = ? AND customer_id IS NULL LIMIT 1');
        $stmt->execute([session_id()]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $pdo->prepare('INSERT INTO carts (session_id) VALUES (?)')->execute([session_id()]);
        return (int) $pdo->lastInsertId();
    }

    public static function mergeGuestCart(int $customerId, ?string $guestSessionId = null): void
    {
        $pdo = Database::connection();
        // Important: after login, session_id changes — use the pre-login session id.
        $sessionKey = $guestSessionId ?: session_id();
        $guest = $pdo->prepare('SELECT id FROM carts WHERE session_id = ? AND customer_id IS NULL LIMIT 1');
        $guest->execute([$sessionKey]);
        $guestId = $guest->fetchColumn();
        if (!$guestId) {
            return;
        }
        $user = $pdo->prepare('SELECT id FROM carts WHERE customer_id = ? LIMIT 1');
        $user->execute([$customerId]);
        $userId = $user->fetchColumn();
        if (!$userId) {
            $pdo->prepare('UPDATE carts SET customer_id = ?, session_id = ? WHERE id = ?')
                ->execute([$customerId, session_id(), $guestId]);
            return;
        }
        $items = $pdo->prepare('SELECT * FROM cart_items WHERE cart_id = ?');
        $items->execute([(int) $guestId]);
        foreach ($items->fetchAll() as $item) {
            self::add(
                (int) $item['product_id'],
                !empty($item['variant_id']) ? (int) $item['variant_id'] : null,
                (int) $item['quantity'],
                (int) $userId
            );
        }
        $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([(int) $guestId]);
        $pdo->prepare('DELETE FROM carts WHERE id = ?')->execute([(int) $guestId]);
    }

    public static function add(int $productId, ?int $variantId = null, int $qty = 1, ?int $cartId = null): array
    {
        $qty = max(1, $qty);
        $product = Product::find($productId);
        if (!$product || !(int) $product['is_visible']) {
            return ['success' => false, 'message' => 'Product not available.'];
        }

        $unitPrice = active_price($product);
        $stock = (int) $product['stock'];
        $variantLabel = null;

        if ($variantId) {
            $stmt = Database::connection()->prepare('SELECT * FROM product_variants WHERE id = ? AND product_id = ? AND is_active = 1');
            $stmt->execute([$variantId, $productId]);
            $variant = $stmt->fetch();
            if (!$variant) {
                return ['success' => false, 'message' => 'Selected variant not available.'];
            }
            $unitPrice = active_price($variant);
            $stock = (int) $variant['stock'];
            $variantLabel = $variant['label'];
        }

        $cartId = $cartId ?: self::cartId();
        $pdo = Database::connection();
        $existing = $pdo->prepare('SELECT * FROM cart_items WHERE cart_id = ? AND product_id = ? AND ' . ($variantId ? 'variant_id = ?' : 'variant_id IS NULL'));
        $params = [$cartId, $productId];
        if ($variantId) {
            $params[] = $variantId;
        }
        $existing->execute($params);
        $row = $existing->fetch();
        $newQty = $qty + (int) ($row['quantity'] ?? 0);
        if ($newQty > $stock) {
            return ['success' => false, 'message' => 'Insufficient stock available.'];
        }

        if ($row) {
            $pdo->prepare('UPDATE cart_items SET quantity = ?, unit_price = ? WHERE id = ?')
                ->execute([$newQty, $unitPrice, $row['id']]);
        } else {
            $pdo->prepare('INSERT INTO cart_items (cart_id, product_id, variant_id, quantity, unit_price) VALUES (?, ?, ?, ?, ?)')
                ->execute([$cartId, $productId, $variantId, $qty, $unitPrice]);
        }

        return ['success' => true, 'message' => 'Added to cart.', 'count' => self::count(), 'variant' => $variantLabel];
    }

    public static function update(int $itemId, int $qty): array
    {
        $cartId = self::cartId();
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT ci.*, p.stock AS product_stock, pv.stock AS variant_stock
            FROM cart_items ci
            JOIN products p ON p.id = ci.product_id
            LEFT JOIN product_variants pv ON pv.id = ci.variant_id
            WHERE ci.id = ? AND ci.cart_id = ?');
        $stmt->execute([$itemId, $cartId]);
        $item = $stmt->fetch();
        if (!$item) {
            return ['success' => false, 'message' => 'Cart item not found.'];
        }
        if ($qty <= 0) {
            return self::remove($itemId);
        }
        $stock = $item['variant_id'] ? (int) $item['variant_stock'] : (int) $item['product_stock'];
        if ($qty > $stock) {
            return ['success' => false, 'message' => 'Not enough stock.'];
        }
        $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE id = ?')->execute([$qty, $itemId]);
        return ['success' => true, 'message' => 'Cart updated.', 'summary' => self::summary()];
    }

    public static function remove(int $itemId): array
    {
        $pdo = Database::connection();
        $pdo->prepare('DELETE FROM cart_items WHERE id = ? AND cart_id = ?')->execute([$itemId, self::cartId()]);
        return ['success' => true, 'message' => 'Item removed.', 'summary' => self::summary()];
    }

    public static function clear(): void
    {
        Database::connection()->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([self::cartId()]);
    }

    public static function items(): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT ci.*, p.name, p.slug, p.image, p.regular_price, p.sale_price, b.name AS brand_name,
                    pv.label AS variant_label, pv.flavor, pv.size
             FROM cart_items ci
             JOIN products p ON p.id = ci.product_id
             LEFT JOIN brands b ON b.id = p.brand_id
             LEFT JOIN product_variants pv ON pv.id = ci.variant_id
             WHERE ci.cart_id = ?
             ORDER BY ci.id DESC'
        );
        $stmt->execute([self::cartId()]);
        return $stmt->fetchAll();
    }

    public static function count(): int
    {
        $stmt = Database::connection()->prepare('SELECT COALESCE(SUM(quantity),0) FROM cart_items WHERE cart_id = ?');
        $stmt->execute([self::cartId()]);
        return (int) $stmt->fetchColumn();
    }

    public static function applyCoupon(string $code): array
    {
        $code = strtoupper(trim($code));
        $stmt = Database::connection()->prepare(
            'SELECT * FROM coupons WHERE code = ? AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([$code]);
        $coupon = $stmt->fetch();
        if (!$coupon) {
            return ['success' => false, 'message' => 'Invalid coupon code.'];
        }
        if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time()) {
            return ['success' => false, 'message' => 'Coupon has expired.'];
        }
        if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
            return ['success' => false, 'message' => 'Coupon usage limit reached.'];
        }
        $summary = self::summary(false);
        if ($summary['subtotal'] < (float) $coupon['min_cart_value']) {
            return ['success' => false, 'message' => 'Minimum cart value not met for this coupon.'];
        }
        Database::connection()->prepare('UPDATE carts SET coupon_code = ? WHERE id = ?')
            ->execute([$code, self::cartId()]);
        return ['success' => true, 'message' => 'Coupon applied.', 'summary' => self::summary()];
    }

    public static function removeCoupon(): void
    {
        Database::connection()->prepare('UPDATE carts SET coupon_code = NULL WHERE id = ?')->execute([self::cartId()]);
    }

    public static function summary(bool $withCoupon = true): array
    {
        $items = self::items();
        $subtotal = 0.0;
        foreach ($items as $item) {
            // Recalculate server-side price
            $product = Product::find((int) $item['product_id']);
            $price = active_price($product ?: ['regular_price' => 0, 'sale_price' => 0]);
            if (!empty($item['variant_id'])) {
                $vstmt = Database::connection()->prepare('SELECT * FROM product_variants WHERE id = ?');
                $vstmt->execute([(int) $item['variant_id']]);
                $variant = $vstmt->fetch();
                if ($variant) {
                    $price = active_price($variant);
                }
            }
            Database::connection()->prepare('UPDATE cart_items SET unit_price = ? WHERE id = ?')
                ->execute([$price, $item['id']]);
            $subtotal += $price * (int) $item['quantity'];
        }

        $discount = 0.0;
        $couponCode = null;
        if ($withCoupon) {
            $cstmt = Database::connection()->prepare('SELECT coupon_code FROM carts WHERE id = ?');
            $cstmt->execute([self::cartId()]);
            $couponCode = $cstmt->fetchColumn() ?: null;
            if ($couponCode) {
                $coupon = Database::connection()->prepare('SELECT * FROM coupons WHERE code = ? AND is_active = 1');
                $coupon->execute([$couponCode]);
                $c = $coupon->fetch();
                if ($c && $subtotal >= (float) $c['min_cart_value']) {
                    $discount = $c['type'] === 'percent'
                        ? ($subtotal * ((float) $c['value'] / 100))
                        : (float) $c['value'];
                    if ($c['max_discount'] !== null) {
                        $discount = min($discount, (float) $c['max_discount']);
                    }
                    $discount = min($discount, $subtotal);
                } else {
                    $couponCode = null;
                }
            }
        }

        $shippingFee = (float) setting('shipping_fee', 79);
        $freeThreshold = (float) setting('free_shipping_threshold', 1499);
        $taxPercent = (float) setting('tax_percent', 0);
        $afterDiscount = max(0, $subtotal - $discount);
        if ($afterDiscount >= $freeThreshold) {
            $shippingFee = 0.0;
        }
        $tax = round($afterDiscount * ($taxPercent / 100), 2);
        $total = $afterDiscount + $shippingFee + $tax;

        return [
            'items' => self::items(),
            'count' => self::count(),
            'subtotal' => round($subtotal, 2),
            'discount' => round($discount, 2),
            'shipping' => round($shippingFee, 2),
            'tax' => $tax,
            'total' => round($total, 2),
            'coupon' => $couponCode,
            'free_shipping_threshold' => $freeThreshold,
        ];
    }
}

<?php
declare(strict_types=1);

final class OrderService
{
    public static function place(array $payload): array
    {
        $summary = CartService::summary();
        if (empty($summary['items'])) {
            return ['success' => false, 'message' => 'Your cart is empty.'];
        }
        if (!current_customer()) {
            return ['success' => false, 'message' => 'Please create an account or login before placing an order.'];
        }

        $method = $payload['payment_method'] ?? '';
        $allowed = [];
        if (setting('payment_cod', '1') === '1') {
            $allowed[] = 'cod';
        }
        if (setting('payment_upi', '1') === '1') {
            $allowed[] = 'upi';
        }
        if (setting('payment_bank', '1') === '1') {
            $allowed[] = 'bank_transfer';
        }
        if (razorpay_configured()) {
            $allowed[] = 'razorpay';
        }
        if (!in_array($method, $allowed, true)) {
            return ['success' => false, 'message' => 'Selected payment method is not available.'];
        }

        $required = ['full_name', 'email', 'phone', 'address', 'city', 'state', 'pincode'];
        foreach ($required as $field) {
            if (empty(trim((string) ($payload[$field] ?? '')))) {
                return ['success' => false, 'message' => 'Please fill all required checkout fields.'];
            }
        }

        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();

            // Lock & validate stock with fresh prices
            foreach ($summary['items'] as $item) {
                if (!empty($item['variant_id'])) {
                    $stmt = $pdo->prepare('SELECT * FROM product_variants WHERE id = ? FOR UPDATE');
                    $stmt->execute([(int) $item['variant_id']]);
                    $variant = $stmt->fetch();
                    if (!$variant || (int) $variant['stock'] < (int) $item['quantity']) {
                        throw new RuntimeException('Insufficient stock for ' . $item['name']);
                    }
                } else {
                    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? FOR UPDATE');
                    $stmt->execute([(int) $item['product_id']]);
                    $product = $stmt->fetch();
                    if (!$product || (int) $product['stock'] < (int) $item['quantity']) {
                        throw new RuntimeException('Insufficient stock for ' . $item['name']);
                    }
                }
            }

            $orderNumber = generate_order_number();
            $customer = current_customer();
            $paymentStatus = $method === 'cod' ? 'cod' : 'pending';
            $status = 'pending';

            $pdo->prepare(
                'INSERT INTO orders (
                    order_number, customer_id, guest_email, status, payment_status, payment_method,
                    subtotal, discount, shipping_fee, tax, total, coupon_code,
                    shipping_name, shipping_email, shipping_phone, shipping_address,
                    shipping_city, shipping_state, shipping_pincode, shipping_country, notes
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $orderNumber,
                $customer['id'] ?? null,
                $payload['email'],
                $status,
                $paymentStatus,
                $method,
                $summary['subtotal'],
                $summary['discount'],
                $summary['shipping'],
                $summary['tax'],
                $summary['total'],
                $summary['coupon'],
                trim($payload['full_name']),
                trim($payload['email']),
                trim($payload['phone']),
                trim($payload['address']),
                trim($payload['city']),
                trim($payload['state']),
                trim($payload['pincode']),
                trim($payload['country'] ?? store_country()),
                trim($payload['notes'] ?? ''),
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, variant_id, product_name, variant_label, sku, unit_price, quantity, line_total)
                 VALUES (?,?,?,?,?,?,?,?,?)'
            );

            foreach ($summary['items'] as $item) {
                $unit = (float) $item['unit_price'];
                $qty = (int) $item['quantity'];
                $itemStmt->execute([
                    $orderId,
                    $item['product_id'],
                    $item['variant_id'] ?: null,
                    $item['name'],
                    $item['variant_label'] ?? null,
                    null,
                    $unit,
                    $qty,
                    $unit * $qty,
                ]);

                if (!empty($item['variant_id'])) {
                    $pdo->prepare('UPDATE product_variants SET stock = stock - ? WHERE id = ?')
                        ->execute([$qty, $item['variant_id']]);
                    $pdo->prepare('UPDATE products SET stock = GREATEST(stock - ?, 0), sold_count = sold_count + ? WHERE id = ?')
                        ->execute([$qty, $qty, $item['product_id']]);
                } else {
                    $pdo->prepare('UPDATE products SET stock = stock - ?, sold_count = sold_count + ? WHERE id = ?')
                        ->execute([$qty, $qty, $item['product_id']]);
                }

                $pdo->prepare(
                    'INSERT INTO inventory_logs (product_id, variant_id, change_qty, reason, reference_type, reference_id)
                     VALUES (?,?,?,?,?,?)'
                )->execute([
                    $item['product_id'],
                    $item['variant_id'] ?: null,
                    -$qty,
                    'Order placed',
                    'order',
                    $orderId,
                ]);
            }

            $pdo->prepare(
                'INSERT INTO payments (order_id, method, amount, status, transaction_id) VALUES (?,?,?,?,?)'
            )->execute([
                $orderId,
                $method,
                $summary['total'],
                $paymentStatus === 'cod' ? 'cod' : 'pending',
                $payload['upi_ref'] ?? null,
            ]);

            if (!empty($summary['coupon'])) {
                $pdo->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE code = ?')
                    ->execute([$summary['coupon']]);
                $cid = $pdo->prepare('SELECT id FROM coupons WHERE code = ?');
                $cid->execute([$summary['coupon']]);
                $couponId = $cid->fetchColumn();
                if ($couponId) {
                    $pdo->prepare(
                        'INSERT INTO coupon_usage (coupon_id, customer_id, order_id, discount_amount) VALUES (?,?,?,?)'
                    )->execute([$couponId, $customer['id'] ?? null, $orderId, $summary['discount']]);
                }
            }

            // Persist address for logged-in customers
            if ($customer) {
                $pdo->prepare(
                    'INSERT INTO addresses (customer_id, full_name, phone, address_line1, city, state, pincode, country, is_default)
                     VALUES (?,?,?,?,?,?,?,?,1)'
                )->execute([
                    $customer['id'],
                    trim($payload['full_name']),
                    trim($payload['phone']),
                    trim($payload['address']),
                    trim($payload['city']),
                    trim($payload['state']),
                    trim($payload['pincode']),
                    trim($payload['country'] ?? store_country()),
                ]);
            }

            CartService::clear();
            CartService::removeCoupon();
            $pdo->commit();

            return [
                'success' => true,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'payment_method' => $method,
                'total' => $summary['total'],
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}

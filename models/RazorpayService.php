<?php
declare(strict_types=1);

final class RazorpayService
{
    public static function createOrder(int $orderId, string $orderNumber, float $amountInr): array
    {
        $keyId = razorpay_key_id();
        $secret = razorpay_key_secret();
        if ($keyId === '' || $secret === '') {
            return ['success' => false, 'message' => 'Razorpay keys are not configured.'];
        }

        $amountPaise = (int) round($amountInr * 100);
        if ($amountPaise < 100) {
            return ['success' => false, 'message' => 'Order amount is too low for Razorpay.'];
        }

        $currency = store_currency() ?: 'PKR';
        $payload = [
            'amount' => $amountPaise,
            'currency' => $currency,
            'receipt' => $orderNumber,
            'notes' => [
                'order_id' => (string) $orderId,
                'order_number' => $orderNumber,
            ],
        ];

        $response = self::request('POST', 'https://api.razorpay.com/v1/orders', $payload, $keyId, $secret);
        if (!$response['success']) {
            return $response;
        }

        $data = $response['data'];
        if (empty($data['id'])) {
            return ['success' => false, 'message' => 'Razorpay did not return an order id.'];
        }

        $pdo = Database::connection();
        $pay = $pdo->prepare('SELECT id FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        $pay->execute([$orderId]);
        $paymentId = (int) ($pay->fetchColumn() ?: 0);
        if ($paymentId) {
            $pdo->prepare('UPDATE payments SET transaction_id = ?, gateway_response = ?, status = ? WHERE id = ?')
                ->execute([
                    (string) $data['id'],
                    json_encode($data),
                    'pending',
                    $paymentId,
                ]);
        }

        return [
            'success' => true,
            'razorpay_order_id' => (string) $data['id'],
            'amount' => $amountPaise,
            'currency' => $currency,
            'key_id' => $keyId,
            'order_number' => $orderNumber,
            'order_id' => $orderId,
        ];
    }

    public static function verifyPaymentSignature(string $razorpayOrderId, string $razorpayPaymentId, string $signature): bool
    {
        $secret = razorpay_key_secret();
        if ($secret === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $razorpayOrderId . '|' . $razorpayPaymentId, $secret);
        return hash_equals($expected, $signature);
    }

    public static function verifyWebhookSignature(string $body, string $signature, string $secret): bool
    {
        if ($secret === '' || $signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $body, $secret);
        return hash_equals($expected, $signature);
    }

    public static function markPaid(int $orderId, string $razorpayPaymentId, array $gatewayPayload = []): void
    {
        $pdo = Database::connection();
        $pdo->prepare("UPDATE orders SET payment_status = 'paid', status = IF(status = 'pending', 'confirmed', status) WHERE id = ?")
            ->execute([$orderId]);

        $pay = $pdo->prepare('SELECT id FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        $pay->execute([$orderId]);
        $paymentId = (int) ($pay->fetchColumn() ?: 0);
        if ($paymentId) {
            $pdo->prepare("UPDATE payments SET status = 'paid', transaction_id = ?, gateway_response = ? WHERE id = ?")
                ->execute([$razorpayPaymentId, json_encode($gatewayPayload), $paymentId]);
        }
    }

    public static function markFailed(int $orderId, array $gatewayPayload = []): void
    {
        $pdo = Database::connection();
        $pdo->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ? AND payment_status = 'pending'")
            ->execute([$orderId]);
        $pay = $pdo->prepare('SELECT id FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        $pay->execute([$orderId]);
        $paymentId = (int) ($pay->fetchColumn() ?: 0);
        if ($paymentId) {
            $pdo->prepare("UPDATE payments SET status = 'failed', gateway_response = ? WHERE id = ?")
                ->execute([json_encode($gatewayPayload), $paymentId]);
        }
    }

    public static function findOrderIdByRazorpayOrder(string $razorpayOrderId): ?int
    {
        $stmt = Database::connection()->prepare(
            'SELECT order_id FROM payments WHERE transaction_id = ? OR gateway_response LIKE ? ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([$razorpayOrderId, '%' . $razorpayOrderId . '%']);
        $id = $stmt->fetchColumn();
        return $id ? (int) $id : null;
    }

    private static function request(string $method, string $url, array $payload, string $keyId, string $secret): array
    {
        $ch = curl_init($url);
        $json = json_encode($payload);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_USERPWD => $keyId . ':' . $secret,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Content-Length: ' . strlen((string) $json),
            ],
            CURLOPT_TIMEOUT => 30,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            return ['success' => false, 'message' => 'Razorpay request failed: ' . $err];
        }

        $data = json_decode($body, true);
        if ($code >= 400) {
            $msg = is_array($data) ? ($data['error']['description'] ?? $data['error']['code'] ?? 'Razorpay error') : 'Razorpay error';
            return ['success' => false, 'message' => (string) $msg, 'data' => $data];
        }

        return ['success' => true, 'data' => is_array($data) ? $data : []];
    }
}

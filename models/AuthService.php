<?php
declare(strict_types=1);

final class AuthService
{
    public static function registerCustomer(array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $phone = trim((string) ($data['phone'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $confirm = (string) ($data['password_confirmation'] ?? '');

        if ($name === '' || $email === '' || $password === '') {
            return ['success' => false, 'message' => 'Name, email and password are required.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Enter a valid email address.'];
        }
        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters.'];
        }
        if ($password !== $confirm) {
            return ['success' => false, 'message' => 'Passwords do not match.'];
        }

        $pdo = Database::connection();
        $exists = $pdo->prepare('SELECT id FROM customers WHERE email = ?');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            return ['success' => false, 'message' => 'An account with this email already exists.'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare('INSERT INTO customers (name, email, phone, password) VALUES (?,?,?,?)')
            ->execute([$name, $email, $phone, $hash]);
        $id = (int) $pdo->lastInsertId();
        self::loginCustomerById($id);
        return ['success' => true, 'message' => 'Account created successfully.'];
    }

    public static function loginCustomer(string $email, string $password): array
    {
        if (!rate_limit('customer_login_' . client_ip(), 8, 900)) {
            return ['success' => false, 'message' => 'Too many login attempts. Try again later.'];
        }
        $stmt = Database::connection()->prepare('SELECT * FROM customers WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $user = $stmt->fetch();
        if (!$user || !(int) $user['is_active'] || !password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }
        self::establishCustomerSession($user);
        return ['success' => true, 'message' => 'Welcome back.'];
    }

    public static function loginCustomerById(int $id): void
    {
        $stmt = Database::connection()->prepare('SELECT * FROM customers WHERE id = ?');
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if ($user) {
            self::establishCustomerSession($user);
        }
    }

    /**
     * Keep guest cart items after login/register by merging with the old session id.
     */
    private static function establishCustomerSession(array $user): void
    {
        $guestSessionId = session_id();
        session_regenerate_id(true);
        $_SESSION['customer'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'] ?? null,
        ];
        CartService::mergeGuestCart((int) $user['id'], $guestSessionId);
        unset($_SESSION['checkout_after_auth'], $_SESSION['checkout_cart_count']);
    }

    public static function logoutCustomer(): void
    {
        unset($_SESSION['customer']);
    }

    public static function loginAdmin(string $email, string $password): array
    {
        $bucket = 'admin_login_' . client_ip();
        if (!rate_limit_ok($bucket, 12, 600)) {
            return ['success' => false, 'message' => 'Too many login attempts. Try again later.'];
        }
        $stmt = Database::connection()->prepare('SELECT * FROM admins WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $admin = $stmt->fetch();
        if (!$admin || !(int) $admin['is_active'] || !password_verify($password, $admin['password'])) {
            rate_limit($bucket, 12, 600);
            return ['success' => false, 'message' => 'Invalid admin credentials.'];
        }
        rate_limit_clear($bucket);
        session_regenerate_id(true);
        $_SESSION['admin'] = [
            'id' => (int) $admin['id'],
            'name' => $admin['name'],
            'email' => $admin['email'],
            'role' => $admin['role'],
        ];
        Database::connection()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')
            ->execute([(int) $admin['id']]);
        return ['success' => true];
    }

    public static function logoutAdmin(): void
    {
        unset($_SESSION['admin']);
    }

    public static function requestPasswordReset(string $email): array
    {
        $email = strtolower(trim($email));
        $stmt = Database::connection()->prepare('SELECT id FROM customers WHERE email = ?');
        $stmt->execute([$email]);
        if (!$stmt->fetch()) {
            return ['success' => true, 'message' => 'If the email exists, a reset link has been generated.'];
        }
        $token = bin2hex(random_bytes(32));
        $pdo = Database::connection();
        $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);
        $pdo->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 1 HOUR))')
            ->execute([$email, hash('sha256', $token)]);
        return [
            'success' => true,
            'message' => 'Reset link generated.',
            'reset_url' => base_url('reset-password.php?token=' . urlencode($token) . '&email=' . urlencode($email)),
        ];
    }

    public static function resetPassword(string $email, string $token, string $password): array
    {
        if (strlen($password) < 8) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters.'];
        }
        $stmt = Database::connection()->prepare(
            'SELECT * FROM password_resets WHERE email = ? AND token = ? AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute([strtolower(trim($email)), hash('sha256', $token)]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['success' => false, 'message' => 'Invalid or expired reset token.'];
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        Database::connection()->prepare('UPDATE customers SET password = ? WHERE email = ?')
            ->execute([$hash, strtolower(trim($email))]);
        Database::connection()->prepare('DELETE FROM password_resets WHERE email = ?')
            ->execute([strtolower(trim($email))]);
        return ['success' => true, 'message' => 'Password updated. You can login now.'];
    }
}

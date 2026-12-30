<?php
declare(strict_types=1);

function app_config(?string $key = null, mixed $default = null): mixed
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config/app.php';
    }
    if ($key === null) {
        return $config;
    }
    return $config[$key] ?? $default;
}

function base_url(string $path = ''): string
{
    $base = rtrim((string) app_config('url'), '/');
    $host = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
    // Never emit localhost links on the live domain
    if ($host === 'jasfit.pk' || $host === 'www.jasfit.pk' || str_ends_with($host, '.jasfit.pk')) {
        $base = 'https://jasfit.pk';
    }
    $path = ltrim($path, '/');
    return $path === '' ? $base : $base . '/' . $path;
}

function asset_url(string $path = ''): string
{
    $rel = 'assets/' . ltrim($path, '/');
    $url = base_url($rel);
    $abs = dirname(__DIR__) . '/' . $rel;
    if (is_file($abs)) {
        $url .= (str_contains($url, '?') ? '&' : '?') . 'v=' . filemtime($abs);
    }
    return $url;
}

function upload_url(string $path = ''): string
{
    return base_url('uploads/' . ltrim($path, '/'));
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function safe_html(?string $html): string
{
    $html = trim((string) $html);
    if ($html === '') {
        return '';
    }
    $allowed = '<p><br><br/><strong><b><em><i><u><ul><ol><li><a><h2><h3><h4><blockquote><table><thead><tbody><tr><th><td><span><div><hr><figure><figcaption>';
    $clean = strip_tags($html, $allowed);
    // Neutralize javascript: links
    $clean = preg_replace('/\shref=("|\')\s*javascript:[^"\']*\1/i', ' href="#"', $clean) ?? $clean;
    $clean = preg_replace('/\son\w+\s*=\s*("|\')[^"\']*\1/i', '', $clean) ?? $clean;
    return $clean;
}

function redirect(string $path): never
{
    if (!preg_match('#^https?://#i', $path)) {
        $path = base_url($path);
    }
    header('Location: ' . $path);
    exit;
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function input(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $_GET[$key] ?? $default;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function money(float|int|string|null $amount): string
{
    $symbol = trim((string) setting('currency_symbol', app_config('currency_symbol', 'PKR')));
    return $symbol . ' ' . number_format((float) $amount, 2);
}

function store_currency(): string
{
    return (string) setting('currency', app_config('currency', 'PKR'));
}

function store_country(): string
{
    return (string) setting('store_country', app_config('country', 'Pakistan'));
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item';
}

function setting(string $key, mixed $default = null): mixed
{
    static $cache = null;
    if ($cache === null) {
        try {
            $stmt = Database::connection()->query('SELECT setting_key, setting_value FROM website_settings');
            $cache = [];
            foreach ($stmt->fetchAll() as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return $cache[$key] ?? $default;
}

function razorpay_key_id(): string
{
    $fromSettings = trim((string) setting('razorpay_key_id', ''));
    if ($fromSettings !== '') {
        return $fromSettings;
    }
    return trim((string) app_config('razorpay_key_id', ''));
}

function razorpay_key_secret(): string
{
    $fromSettings = trim((string) setting('razorpay_key_secret', ''));
    if ($fromSettings !== '') {
        return $fromSettings;
    }
    return trim((string) app_config('razorpay_key_secret', ''));
}

function razorpay_keys_present(): bool
{
    return razorpay_key_id() !== '' && razorpay_key_secret() !== '';
}

function razorpay_configured(): bool
{
    return setting('payment_razorpay', '0') === '1' && razorpay_keys_present();
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $value;
}

function csrf_token(): string
{
    $key = (string) app_config('csrf_key');
    if (empty($_SESSION[$key])) {
        $_SESSION[$key] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$key];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $key = (string) app_config('csrf_key');
    $token = $token ?? ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    return is_string($token) && isset($_SESSION[$key]) && hash_equals($_SESSION[$key], $token);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || str_contains($uri, '/api/')) {
            json_response(['success' => false, 'message' => 'Invalid CSRF token.'], 419);
        }
        http_response_code(419);
        exit('Invalid CSRF token.');
    }
}

function current_customer(): ?array
{
    return $_SESSION['customer'] ?? null;
}

function current_admin(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function safe_redirect_path(?string $path, string $fallback = 'account.php'): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return $fallback;
    }
    // Absolute same-site URL → strip to path relative to app base
    $base = rtrim((string) app_config('url'), '/');
    if (preg_match('#^https?://#i', $path)) {
        if (str_starts_with($path, $base . '/') || $path === $base) {
            $path = substr($path, strlen($base));
        } else {
            return $fallback;
        }
    }
    $path = ltrim($path, '/');
    // Block protocol-relative / external / weird targets
    if ($path === '' || str_contains($path, '://') || str_starts_with($path, '//') || str_contains($path, '..')) {
        return $fallback;
    }
    // Strip accidental app folder prefix (e.g. jsfit/checkout.php)
    $basePath = trim((string) (parse_url($base, PHP_URL_PATH) ?? ''), '/');
    if ($basePath !== '' && str_starts_with($path, $basePath . '/')) {
        $path = substr($path, strlen($basePath) + 1);
    }
    return $path !== '' ? $path : $fallback;
}

function require_customer(?string $redirectTo = null, string $message = 'Please create an account or login to continue checkout.'): void
{
    if (!current_customer()) {
        $target = $redirectTo ?? (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/checkout.php', PHP_URL_PATH) ?? 'checkout.php');
        $safe = safe_redirect_path($target, 'checkout.php');
        flash('error', $message);
        redirect('register.php?redirect=' . rawurlencode($safe));
    }
}

function require_admin(): void
{
    if (!current_admin()) {
        redirect('admin/login.php');
    }
}

function view(string $path, array $data = [], ?string $layout = 'layouts/main'): void
{
    extract($data, EXTR_SKIP);
    $viewFile = __DIR__ . '/../views/' . $path . '.php';
    if (!is_file($viewFile)) {
        throw new RuntimeException('View not found: ' . $path);
    }
    ob_start();
    include $viewFile;
    $content = ob_get_clean();
    if ($layout) {
        include __DIR__ . '/../views/' . $layout . '.php';
        return;
    }
    echo $content;
}

function product_image_url(?string $path): string
{
    if (!$path) {
        return asset_url('images/products/placeholder.svg');
    }
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    if (str_starts_with($path, 'assets/')) {
        return base_url($path);
    }
    return upload_url($path);
}

function truncate(string $text, int $limit = 120): string
{
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit - 1)) . '…';
}

function discount_percent(float $price, float $salePrice): int
{
    if ($price <= 0 || $salePrice <= 0 || $salePrice >= $price) {
        return 0;
    }
    return (int) round((($price - $salePrice) / $price) * 100);
}

function active_price(array $product): float
{
    $sale = (float) ($product['sale_price'] ?? 0);
    $regular = (float) ($product['regular_price'] ?? 0);
    return $sale > 0 && $sale < $regular ? $sale : $regular;
}

function generate_order_number(): string
{
    return 'JSF' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function rate_limit(string $bucket, int $maxAttempts = 5, int $windowSeconds = 900): bool
{
    $key = 'rl_' . $bucket;
    $now = time();
    $data = $_SESSION[$key] ?? ['count' => 0, 'start' => $now];
    if (($now - (int) $data['start']) > $windowSeconds) {
        $data = ['count' => 0, 'start' => $now];
    }
    $data['count']++;
    $_SESSION[$key] = $data;
    return $data['count'] <= $maxAttempts;
}

/** True if still under the limit (does not consume an attempt). */
function rate_limit_ok(string $bucket, int $maxAttempts = 5, int $windowSeconds = 900): bool
{
    $key = 'rl_' . $bucket;
    $now = time();
    $data = $_SESSION[$key] ?? ['count' => 0, 'start' => $now];
    if (($now - (int) $data['start']) > $windowSeconds) {
        return true;
    }
    return (int) $data['count'] < $maxAttempts;
}

function rate_limit_clear(string $bucket): void
{
    unset($_SESSION['rl_' . $bucket]);
}

function safe_upload(array $file, string $subdir): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $max = ((int) app_config('upload_max_mb', 5)) * 1024 * 1024;
    if (($file['size'] ?? 0) > $max) {
        return null;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = app_config('allowed_image_types', []);
    if (!in_array($mime, $allowed, true)) {
        return null;
    }
    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        default => null,
    };
    if (!$ext) {
        return null;
    }
    $dir = __DIR__ . '/../uploads/' . trim($subdir, '/');
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return null;
    }
    return trim($subdir, '/') . '/' . $name;
}

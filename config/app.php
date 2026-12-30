<?php
declare(strict_types=1);

$env = static function (string $key, string $default = '') : string {
    if (function_exists('env_value')) {
        return (string) (env_value($key, $default) ?? $default);
    }
    $v = getenv($key);
    return ($v !== false && $v !== '') ? (string) $v : $default;
};

$appUrl = $env('JSFIT_APP_URL', 'https://jasfit.pk');
// Safety: never ship localhost links when request host is the live domain
$reqHost = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
if ($reqHost === 'jasfit.pk' || $reqHost === 'www.jasfit.pk' || str_ends_with($reqHost, '.jasfit.pk')) {
    $appUrl = 'https://jasfit.pk';
}

return [
    'name' => 'JASFIT',
    'tagline' => 'Train Harder. Recover Faster. Live Stronger.',
    'url' => $appUrl,
    'currency' => 'PKR',
    'currency_symbol' => 'PKR',
    'country' => 'Pakistan',
    'timezone' => 'Asia/Karachi',
    'locale' => 'en_PK',
    'debug' => $env('JSFIT_DEBUG', '0') === '1',
    'session_name' => 'jsfit_session',
    'csrf_key' => 'jsfit_csrf_token',
    'upload_max_mb' => 5,
    'allowed_image_types' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
    'low_stock_threshold' => 5,
    'items_per_page' => 12,
    'razorpay_key_id' => $env('RAZORPAY_KEY_ID', ''),
    'razorpay_key_secret' => $env('RAZORPAY_KEY_SECRET', ''),
    'mail_from' => $env('JSFIT_MAIL_FROM', 'noreply@jasfit.pk'),
    'admin_path' => '/admin',
];

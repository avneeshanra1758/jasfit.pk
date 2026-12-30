<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/bootstrap.php';
require_admin();

if (!function_exists('admin_url')) {
    function admin_url(string $path = ''): string
    {
        return base_url('admin/' . ltrim($path, '/'));
    }
}

if (!function_exists('admin_nav_active')) {
    function admin_nav_active(string $href, string $phpSelf): bool
    {
        $needle = '/admin/' . ltrim($href, '/');
        if ($href === 'index.php') {
            return str_ends_with($phpSelf, '/admin/index.php') || str_ends_with($phpSelf, '/admin/');
        }
        return str_contains($phpSelf, $needle) || str_contains($phpSelf, '/admin/' . dirname($href));
    }
}

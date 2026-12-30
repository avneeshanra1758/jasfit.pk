<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$slug = trim((string) ($_GET['slug'] ?? ''));
$stmt = Database::connection()->prepare('SELECT * FROM pages WHERE slug = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$slug]);
$page = $stmt->fetch();
if (!$page) {
    http_response_code(404);
    view('pages/404', ['pageTitle' => 'Page Not Found | JASFIT']);
    exit;
}
view('pages/show', [
    'pageTitle' => ($page['meta_title'] ?: $page['title']) . ' | JASFIT',
    'metaDescription' => $page['meta_description'] ?? '',
    'page' => $page,
]);

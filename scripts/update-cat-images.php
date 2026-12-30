<?php
require dirname(__DIR__) . '/includes/bootstrap.php';
$pdo = Database::connection();
$map = [
    'whey-protein' => 'assets/images/categories/home-cat-whey-protein.webp',
    'creatine' => 'assets/images/categories/home-cat-creatine.webp',
    'pre-workout' => 'assets/images/categories/home-cat-pre-workout.webp',
    'bcaa' => 'assets/images/categories/home-cat-bcaa.webp',
    'fat-burner' => 'assets/images/categories/home-cat-fat-burner.webp',
    'multivitamins' => 'assets/images/categories/home-cat-multivitamins.webp',
    'weight-gainer' => 'assets/images/categories/home-cat-weight-gainer.webp',
    'shaker-bottles' => 'assets/images/categories/home-cat-shaker-bottles.webp',
];
$st = $pdo->prepare('UPDATE categories SET image=? WHERE slug=?');
foreach ($map as $slug => $path) {
    $st->execute([$path, $slug]);
    echo "updated {$slug}\n";
}

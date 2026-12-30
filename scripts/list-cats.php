<?php
require __DIR__ . '/../includes/bootstrap.php';
$cats = Category::featuredCards(12);
foreach ($cats as $c) {
    echo ($c['slug'] ?? '') . ' | ' . ($c['name'] ?? '') . PHP_EOL;
}

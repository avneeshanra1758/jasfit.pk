<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$brands = Brand::all();
view('pages/brands', ['pageTitle' => 'Brands | JASFIT', 'brands' => $brands]);

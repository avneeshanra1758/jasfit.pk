<?php
$x = file_get_contents('https://www.bravonutrition.pk/product-sitemap.xml');
preg_match_all('#<loc>(https://www\.bravonutrition\.pk/product/[^<]+)</loc>#i', $x, $m);
foreach ($m[1] as $u) {
    if (preg_match('/gold-standard-100|gold-standard-whey|100-whey|optimum.*whey|animal-mass|syntha-6(?!-edge)|levro-bcaa|outlift(?!-burn)/i', $u)) {
        echo $u . "\n";
    }
}
echo "---- all optimum ----\n";
foreach ($m[1] as $u) {
    if (stripos($u, 'optimum') !== false) {
        echo $u . "\n";
    }
}

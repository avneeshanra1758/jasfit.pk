<?php
$x = file_get_contents('https://www.bravonutrition.pk/product-sitemap.xml');
preg_match_all('#<loc>(https://www\.bravonutrition\.pk/product/[^<]+)</loc>#i', $x, $m);
foreach ($m[1] as $u) {
    if (stripos($u, 'optimum') !== false || stripos($u, 'syntha') !== false || stripos($u, 'animal-mass') !== false || stripos($u, 'levro-bcaa') !== false || stripos($u, 'outlift') !== false) {
        echo $u . "\n";
    }
}

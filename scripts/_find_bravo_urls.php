<?php
$x = file_get_contents('https://www.bravonutrition.pk/product-sitemap.xml');
preg_match_all('#<loc>(https://www\.bravonutrition\.pk/product/[^<]+)</loc>#i', $x, $m);
$needles = [
    'gold-standard',
    'syntha',
    'animal-mass',
    'animal-pak',
    'levro',
    'bcaa',
    'creatine',
    'outlift',
    'serious-mass',
    'nitro-tech',
    'iso100',
    'shaker',
    'opti-men',
    'optimen',
];
foreach ($m[1] as $u) {
    foreach ($needles as $n) {
        if (stripos($u, $n) !== false) {
            echo $u . "\n";
            break;
        }
    }
}

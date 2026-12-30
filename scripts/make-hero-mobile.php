<?php
declare(strict_types=1);

$srcPath = dirname(__DIR__) . '/assets/images/banners/hero-banner.webp';
$src = @imagecreatefromwebp($srcPath);
if (!$src) {
    $src = imagecreatefrompng(dirname(__DIR__) . '/assets/images/banners/hero-banner.png');
}
$W = imagesx($src);
$H = imagesy($src);
$mw = 1080;
$mh = 1400;
$m = imagecreatetruecolor($mw, $mh);
imagealphablending($m, true);
imagecopyresampled($m, $src, 0, 0, 780, 40, $mw, $mh, 1050, $H - 60);

for ($y = (int) ($mh * 0.42); $y < $mh; $y++) {
    $t = ($y - $mh * 0.42) / ($mh * 0.58);
    $a = (int) (127 - min(100, $t * 105));
    $col = imagecolorallocatealpha($m, 0, 0, 0, max(20, $a));
    imageline($m, 0, $y, $mw, $y, $col);
}

imagewebp($m, dirname(__DIR__) . '/assets/images/banners/hero-banner-mobile.webp', 84);
echo "mobile banner rebuilt\n";
imagedestroy($m);
imagedestroy($src);

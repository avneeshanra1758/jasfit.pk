<?php
declare(strict_types=1);

/**
 * Build a usable gym background from the reference mockup:
 * crop fake header, keep athlete, darken left for HTML copy.
 */
$srcPath = __DIR__ . '/../assets/images/banners/hero-athlete.jpg';
$src = imagecreatefromjpeg($srcPath);
if (!$src) {
    fwrite(STDERR, "Failed to load hero-athlete.jpg\n");
    exit(1);
}

$w = imagesx($src);
$h = imagesy($src);

$top = (int) round($h * 0.17);
$ch = $h - $top;
$cw = $w;

$out = imagecreatetruecolor($cw, $ch);
imagecopy($out, $src, 0, 0, 0, $top, $cw, $ch);
imagealphablending($out, true);

// Soft left wash — HTML text sits here
$leftSpan = (int) ($cw * 0.52);
for ($x = 0; $x < $leftSpan; $x++) {
    $p = 1 - ($x / max(1, $leftSpan));
    $opacity = (int) round(127 * (1 - pow($p, 1.15) * 0.88));
    $opacity = max(0, min(127, $opacity));
    $c = imagecolorallocatealpha($out, 6, 6, 6, $opacity);
    imageline($out, $x, 0, $x, $ch, $c);
}

// Soft bottom for quick-nav glass
for ($y = (int) ($ch * 0.68); $y < $ch; $y++) {
    $p = ($y - $ch * 0.68) / max(1, ($ch * 0.32));
    $opacity = (int) round(127 * (1 - 0.65 * $p));
    $opacity = max(0, min(127, $opacity));
    $c = imagecolorallocatealpha($out, 5, 5, 5, $opacity);
    imageline($out, 0, $y, $cw, $y, $c);
}

$jpg = __DIR__ . '/../assets/images/banners/hero-pro.jpg';
$webp = __DIR__ . '/../assets/images/banners/hero-pro.webp';
imagejpeg($out, $jpg, 90);
if (function_exists('imagewebp')) {
    imagewebp($out, $webp, 88);
}

echo "Created {$cw}x{$ch} hero-pro\n";
imagedestroy($src);
imagedestroy($out);

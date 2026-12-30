<?php
declare(strict_types=1);

/**
 * Builds a full-bleed hero banner from catalog product shots.
 * Run: c:\xampp\php\php.exe -d extension=gd -d memory_limit=1G scripts/make-hero-banner.php
 */

$dir = dirname(__DIR__);
$outDir = $dir . '/assets/images/banners';
if (!is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}

$W = 1920;
$H = 900;

$canvas = imagecreatetruecolor($W, $H);
imagealphablending($canvas, true);

// Dark athletic gradient base
for ($y = 0; $y < $H; $y++) {
    $t = $y / max(1, $H - 1);
    $r = (int) (8 + $t * 12);
    $g = (int) (8 + $t * 6);
    $b = (int) (8 + $t * 4);
    $col = imagecolorallocate($canvas, $r, $g, $b);
    imageline($canvas, 0, $y, $W, $y, $col);
}

// Orange glow blobs (right side)
$glow = imagecreatetruecolor($W, $H);
imagealphablending($glow, false);
imagesavealpha($glow, true);
$clear = imagecolorallocatealpha($glow, 0, 0, 0, 127);
imagefilledrectangle($glow, 0, 0, $W, $H, $clear);
imagealphablending($glow, true);

for ($i = 0; $i < 3; $i++) {
    $cx = (int) ($W * (0.72 + $i * 0.08));
    $cy = (int) ($H * (0.28 + $i * 0.18));
    $rad = (int) (220 - $i * 40);
    for ($rr = $rad; $rr > 0; $rr -= 4) {
        $alpha = (int) min(120, 10 + ($rad - $rr) * 0.35);
        $col = imagecolorallocatealpha($glow, 255, 75, 11, $alpha);
        imagefilledellipse($glow, $cx, $cy, $rr * 2, $rr * 2, $col);
    }
}
imagecopy($canvas, $glow, 0, 0, 0, 0, $W, $H);
imagedestroy($glow);

// Soft vignette left for text readability
for ($x = 0; $x < (int) ($W * 0.62); $x++) {
    $t = 1 - ($x / ($W * 0.62));
    $a = (int) min(110, $t * 115);
    $col = imagecolorallocatealpha($canvas, 0, 0, 0, 127 - (int) ($a * 0.55));
    // approximate darken by drawing semi-transparent black lines
    $shade = imagecolorallocatealpha($canvas, 0, 0, 0, (int) (127 - min(100, $t * 95)));
    imageline($canvas, $x, 0, $x, $H, $shade);
}

function load_product(string $path): ?GdImage
{
    if (!is_file($path)) {
        return null;
    }
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    return match ($ext) {
        'webp' => @imagecreatefromwebp($path) ?: null,
        'png' => @imagecreatefrompng($path) ?: null,
        'jpg', 'jpeg' => @imagecreatefromjpeg($path) ?: null,
        default => null,
    };
}

/** Remove near-white background and return truecolor with alpha */
function knockout_white(GdImage $img): GdImage
{
    $w = imagesx($img);
    $h = imagesy($img);
    $out = imagecreatetruecolor($w, $h);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    $transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
    imagefilledrectangle($out, 0, 0, $w, $h, $transparent);
    imagealphablending($out, true);

    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $rgb = imagecolorat($img, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            // white / near-white bg
            if ($r > 245 && $g > 245 && $b > 245) {
                continue;
            }
            if ($r > 235 && $g > 235 && $b > 235) {
                $a = (int) min(100, (($r + $g + $b) / 3 - 235) * 4);
                $col = imagecolorallocatealpha($out, $r, $g, $b, $a);
                imagesetpixel($out, $x, $y, $col);
                continue;
            }
            $col = imagecolorallocatealpha($out, $r, $g, $b, 0);
            imagesetpixel($out, $x, $y, $col);
        }
    }
    return $out;
}

function place_product(GdImage $canvas, GdImage $product, int $destX, int $destY, int $targetH): void
{
    $pw = imagesx($product);
    $ph = imagesy($product);
    $tw = (int) round($pw * ($targetH / $ph));
    $th = $targetH;
    $tmp = imagecreatetruecolor($tw, $th);
    imagealphablending($tmp, false);
    imagesavealpha($tmp, true);
    $t = imagecolorallocatealpha($tmp, 0, 0, 0, 127);
    imagefilledrectangle($tmp, 0, 0, $tw, $th, $t);
    imagealphablending($tmp, true);
    imagecopyresampled($tmp, $product, 0, 0, 0, 0, $tw, $th, $pw, $ph);

    // soft shadow
    $shadow = imagecolorallocatealpha($canvas, 0, 0, 0, 80);
    imagefilledellipse($canvas, $destX + (int) ($tw / 2), $destY + $th - 8, (int) ($tw * 0.7), 36, $shadow);

    imagecopy($canvas, $tmp, $destX, $destY, 0, 0, $tw, $th);
    imagedestroy($tmp);
}

$catalog = $dir . '/assets/images/catalog';
$slots = [
    // path, x, y, height — start around mid canvas so products fill right half clearly
    [$catalog . '/img-006.webp', 620, 150, 660],   // Serious Mass
    [$catalog . '/img-004.webp', 820, 190, 600],   // NO-Xplode
    [$catalog . '/img-040.webp', 1000, 90, 740],   // Nitro Tech hero
    [$catalog . '/img-012.webp', 1260, 170, 620],  // Gold ISO
    [$catalog . '/img-050.webp', 1480, 230, 540],  // Fat burner stack
];

foreach ($slots as [$path, $x, $y, $hh]) {
    $img = load_product($path);
    if (!$img) {
        continue;
    }
    // Downscale before knockout for speed
    $sw = imagesx($img);
    $sh = imagesy($img);
    $mw = 700;
    $mh = (int) round($sh * ($mw / $sw));
    $small = imagecreatetruecolor($mw, $mh);
    imagecopyresampled($small, $img, 0, 0, 0, 0, $mw, $mh, $sw, $sh);
    imagedestroy($img);
    $cut = knockout_white($small);
    imagedestroy($small);
    place_product($canvas, $cut, $x, $y, $hh);
    imagedestroy($cut);
}

// Subtle bottom fade
for ($y = $H - 120; $y < $H; $y++) {
    $t = ($y - ($H - 120)) / 120;
    $a = (int) (127 - $t * 40);
    $col = imagecolorallocatealpha($canvas, 0, 0, 0, max(40, $a));
    imageline($canvas, 0, $y, $W, $y, $col);
}

$desktop = $outDir . '/hero-banner.webp';
$mobile = $outDir . '/hero-banner-mobile.webp';
$png = $outDir . '/hero-banner.png';

if (function_exists('imagewebp')) {
    imagewebp($canvas, $desktop, 82);
} else {
    imagepng($canvas, $png, 6);
}

// Mobile crop: focus right products + keep left dark for text
$mw = 1080;
$mh = 1350;
$mobileCanvas = imagecreatetruecolor($mw, $mh);
imagecopyresampled($mobileCanvas, $canvas, 0, 0, 420, 0, $mw, $mh, 1100, $H);
// Extra left shade for mobile text
for ($x = 0; $x < (int) ($mw * 0.75); $x++) {
    $t = 1 - ($x / ($mw * 0.75));
    $col = imagecolorallocatealpha($mobileCanvas, 0, 0, 0, (int) (127 - min(95, $t * 100)));
    imageline($mobileCanvas, $x, 0, $x, $mh, $col);
}

if (function_exists('imagewebp')) {
    imagewebp($mobileCanvas, $mobile, 82);
    imagepng($canvas, $png, 7);
} else {
    imagepng($mobileCanvas, $outDir . '/hero-banner-mobile.png', 6);
}

imagedestroy($mobileCanvas);
imagedestroy($canvas);

echo "Hero banners created in assets/images/banners/\n";
echo is_file($desktop) ? "desktop: hero-banner.webp\n" : "desktop: hero-banner.png\n";
echo is_file($mobile) ? "mobile: hero-banner-mobile.webp\n" : "mobile: hero-banner-mobile.png\n";

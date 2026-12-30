<?php
declare(strict_types=1);

/**
 * Builds clean header/footer logo assets from the uploaded JSFIT mark (JPG).
 * - Crops excess black padding
 * - Keeps black plate (matches dark header)
 * - Writes PNG variants used by the storefront
 *
 * Run: c:\xampp\php\php.exe -d extension=gd -d memory_limit=512M scripts/make-logo-from-jpg.php
 */

$root = dirname(__DIR__);
$candidates = [
    $root . '/assets/images/jsfit-logo-source.jpg',
    $root . '/logo-source.jpg',
    $root . '/logo.png',
];

$srcPath = null;
foreach ($candidates as $path) {
    if (is_file($path)) {
        $srcPath = $path;
        break;
    }
}

if ($srcPath === null) {
    fwrite(STDERR, "Missing logo source image\n");
    exit(1);
}

$ext = strtolower(pathinfo($srcPath, PATHINFO_EXTENSION));
$src = match ($ext) {
    'jpg', 'jpeg' => imagecreatefromjpeg($srcPath),
    'png' => imagecreatefrompng($srcPath),
    'webp' => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($srcPath) : false,
    default => false,
};

if (!$src) {
    fwrite(STDERR, "Could not read {$srcPath}\n");
    exit(1);
}

$sw = imagesx($src);
$sh = imagesy($src);

// Find content bounds (anything brighter than near-black)
$minX = $sw;
$minY = $sh;
$maxX = 0;
$maxY = 0;
for ($y = 0; $y < $sh; $y++) {
    for ($x = 0; $x < $sw; $x++) {
        $rgb = imagecolorat($src, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        $lum = 0.299 * $r + 0.587 * $g + 0.114 * $b;
        if ($lum > 28) {
            if ($x < $minX) $minX = $x;
            if ($y < $minY) $minY = $y;
            if ($x > $maxX) $maxX = $x;
            if ($y > $maxY) $maxY = $y;
        }
    }
}

if ($maxX <= $minX || $maxY <= $minY) {
    fwrite(STDERR, "Could not detect logo content\n");
    exit(1);
}

$pad = (int) max(8, round(min($sw, $sh) * 0.035));
$minX = max(0, $minX - $pad);
$minY = max(0, $minY - $pad);
$maxX = min($sw - 1, $maxX + $pad);
$maxY = min($sh - 1, $maxY + $pad);
$cw = $maxX - $minX + 1;
$ch = $maxY - $minY + 1;

$cropped = imagecreatetruecolor($cw, $ch);
imagecopy($cropped, $src, 0, 0, $minX, $minY, $cw, $ch);
imagedestroy($src);

function save_logo_variant($srcImg, int $targetH, string $path, int $radius = 0): array
{
    $sw = imagesx($srcImg);
    $sh = imagesy($srcImg);
    $tw = (int) max(1, round($sw * ($targetH / $sh)));
    $th = $targetH;

    $scaled = imagecreatetruecolor($tw, $th);
    imagealphablending($scaled, false);
    imagesavealpha($scaled, true);
    $black = imagecolorallocate($scaled, 0, 0, 0);
    imagefilledrectangle($scaled, 0, 0, $tw, $th, $black);
    imagecopyresampled($scaled, $srcImg, 0, 0, 0, 0, $tw, $th, $sw, $sh);

    if ($radius > 0) {
        $out = imagecreatetruecolor($tw, $th);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        $transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
        imagefilledrectangle($out, 0, 0, $tw, $th, $transparent);
        imagealphablending($out, true);
        $fill = imagecolorallocate($out, 0, 0, 0);
        $r = min($radius, (int) floor(min($tw, $th) / 2));
        imagefilledellipse($out, $r, $r, $r * 2, $r * 2, $fill);
        imagefilledellipse($out, $tw - $r - 1, $r, $r * 2, $r * 2, $fill);
        imagefilledellipse($out, $r, $th - $r - 1, $r * 2, $r * 2, $fill);
        imagefilledellipse($out, $tw - $r - 1, $th - $r - 1, $r * 2, $r * 2, $fill);
        imagefilledrectangle($out, $r, 0, $tw - $r - 1, $th - 1, $fill);
        imagefilledrectangle($out, 0, $r, $tw - 1, $th - $r - 1, $fill);
        imagecopy($out, $scaled, 0, 0, 0, 0, $tw, $th);
        imagedestroy($scaled);
        $scaled = $out;
    }

    imagepng($scaled, $path, 6);
    $size = [$tw, $th];
    imagedestroy($scaled);
    return $size;
}

$dir = $root . '/assets/images';
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}

$header = save_logo_variant($cropped, 128, $dir . '/jsfit-logo.png', 18);
save_logo_variant($cropped, 128, $dir . '/logo-header-sm.png', 18);
save_logo_variant($cropped, 220, $dir . '/logo-header.png', 22);
imagejpeg($cropped, $dir . '/jsfit-logo-source.jpg', 92);

// Root favicon / fallback mark
$markH = 96;
$markW = (int) max(1, round($cw * ($markH / $ch)));
$mark = imagecreatetruecolor($markW, $markH);
imagecopyresampled($mark, $cropped, 0, 0, 0, 0, $markW, $markH, $cw, $ch);
imagepng($mark, $root . '/logo.png', 6);
imagepng($mark, $dir . '/logo.png', 6);
imagedestroy($mark);
imagedestroy($cropped);

echo "Logo ready: {$header[0]}x{$header[1]} -> assets/images/jsfit-logo.png\n";

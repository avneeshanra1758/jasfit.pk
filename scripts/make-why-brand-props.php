<?php
/**
 * Decorative props for Why Choose + Brand Showcase.
 * Run: c:\xampp\php\php.exe -d extension=gd -d memory_limit=512M scripts/make-why-brand-props.php
 */
$dir = dirname(__DIR__) . '/assets/images/banners';
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

function load_image(string $path)
{
    if (!is_file($path)) {
        return null;
    }
    $info = @getimagesize($path);
    if (!$info) {
        return null;
    }
    return match ($info[2]) {
        IMAGETYPE_JPEG => imagecreatefromjpeg($path),
        IMAGETYPE_PNG => imagecreatefrompng($path),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? imagecreatefromwebp($path) : null,
        default => null,
    };
}

function canvas(int $w, int $h)
{
    $im = imagecreatetruecolor($w, $h);
    imagealphablending($im, false);
    imagesavealpha($im, true);
    $t = imagecolorallocatealpha($im, 0, 0, 0, 127);
    imagefilledrectangle($im, 0, 0, $w, $h, $t);
    imagealphablending($im, true);
    return $im;
}

function paste_contain($dst, $src, int $dx, int $dy, int $dw, int $dh): void
{
    if (!$src) {
        return;
    }
    $sw = imagesx($src);
    $sh = imagesy($src);
    $scale = min($dw / $sw, $dh / $sh);
    $nw = (int) round($sw * $scale);
    $nh = (int) round($sh * $scale);
    $x = $dx + (int) (($dw - $nw) / 2);
    $y = $dy + (int) (($dh - $nh) / 2);
    imagecopyresampled($dst, $src, $x, $y, 0, 0, $nw, $nh, $sw, $sh);
}

function key_black_to_alpha($src, float $threshold = 22)
{
    $w = imagesx($src);
    $h = imagesy($src);
    $out = canvas($w, $h);
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $rgb = imagecolorat($src, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            $a = ($rgb & 0x7F000000) >> 24;
            $luma = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
            if ($luma < $threshold) {
                continue;
            }
            $alpha = 0;
            if ($luma < $threshold + 28) {
                $alpha = (int) round(127 * (1 - (($luma - $threshold) / 28)));
            }
            if ($a > 0) {
                $alpha = max($alpha, $a);
            }
            $col = imagecolorallocatealpha($out, $r, $g, $b, min(127, $alpha));
            imagesetpixel($out, $x, $y, $col);
        }
    }
    return $out;
}

function draw_hex_dumbbell(int $w = 900, int $h = 520)
{
    $im = canvas($w, $h);
    $black = imagecolorallocate($im, 18, 18, 18);
    $mid = imagecolorallocate($im, 42, 42, 42);
    $hi = imagecolorallocate($im, 90, 90, 90);
    $edge = imagecolorallocate($im, 12, 12, 12);

    // bar
    imagefilledrectangle($im, (int) ($w * 0.18), (int) ($h * 0.46), (int) ($w * 0.82), (int) ($h * 0.54), $mid);
    imagefilledrectangle($im, (int) ($w * 0.18), (int) ($h * 0.46), (int) ($w * 0.82), (int) ($h * 0.48), $hi);

    $drawHex = static function ($im, int $cx, int $cy, int $rx, int $ry, $fill, $stroke) {
        $pts = [];
        for ($i = 0; $i < 6; $i++) {
            $ang = deg2rad(30 + $i * 60);
            $pts[] = (int) round($cx + cos($ang) * $rx);
            $pts[] = (int) round($cy + sin($ang) * $ry);
        }
        imagefilledpolygon($im, $pts, $fill);
        imagepolygon($im, $pts, $stroke);
    };

    foreach ([[0.22, 0.5, 78, 95], [0.34, 0.5, 62, 78], [0.66, 0.5, 62, 78], [0.78, 0.5, 78, 95]] as [$px, $py, $rx, $ry]) {
        $drawHex($im, (int) ($w * $px), (int) ($h * $py), $rx, $ry, $black, $edge);
        // highlight rim
        $drawHex($im, (int) ($w * $px) - 4, (int) ($h * $py) - 6, (int) ($rx * 0.72), (int) ($ry * 0.72), $mid, $hi);
    }

    return $im;
}

function draw_weight_plate(int $size = 720)
{
    $im = canvas($size, $size);
    $outer = imagecolorallocate($im, 28, 28, 28);
    $ring = imagecolorallocate($im, 55, 55, 55);
    $inner = imagecolorallocate($im, 14, 14, 14);
    $hole = imagecolorallocatealpha($im, 0, 0, 0, 127);
    $hi = imagecolorallocate($im, 110, 110, 110);

    $cx = $cy = (int) ($size / 2);
    imagefilledellipse($im, $cx, $cy, $size - 20, $size - 20, $outer);
    imageellipse($im, $cx, $cy, $size - 40, $size - 40, $hi);
    imagefilledellipse($im, $cx, $cy, (int) ($size * 0.62), (int) ($size * 0.62), $ring);
    imagefilledellipse($im, $cx, $cy, (int) ($size * 0.38), (int) ($size * 0.38), $inner);
    imagealphablending($im, false);
    imagefilledellipse($im, $cx, $cy, (int) ($size * 0.16), (int) ($size * 0.16), $hole);
    imagealphablending($im, true);
    // knurling-ish dots
    $dot = imagecolorallocate($im, 70, 70, 70);
    for ($a = 0; $a < 360; $a += 12) {
        $rad = deg2rad($a);
        $r = (int) ($size * 0.28);
        imagefilledellipse($im, (int) ($cx + cos($rad) * $r), (int) ($cy + sin($rad) * $r), 6, 6, $dot);
    }
    return $im;
}

$root = dirname(__DIR__);
$shakerSrc = load_image($root . '/assets/images/categories/float-shaker.png')
    ?: load_image($root . '/assets/images/catalog/img-020.webp');
$wheySrc = load_image($root . '/assets/images/categories/float-whey.png')
    ?: load_image($root . '/assets/images/catalog/img-040.webp');
$athleteSrc = load_image($root . '/assets/images/banners/deals-panel-bg.jpg')
    ?: load_image($root . '/assets/images/banners/hero-athlete.jpg');

// Why props collage: dumbbell + shaker + whey spill look
$why = canvas(1100, 900);
$dumbbell = draw_hex_dumbbell(980, 520);
paste_contain($why, $dumbbell, 40, 20, 980, 420);
if ($wheySrc) {
    $wheyCut = key_black_to_alpha($wheySrc, 16);
    paste_contain($why, $wheyCut, 520, 360, 520, 520);
    imagedestroy($wheyCut);
}
if ($shakerSrc) {
    $shakerCut = key_black_to_alpha($shakerSrc, 14);
    paste_contain($why, $shakerCut, 120, 380, 420, 500);
    imagedestroy($shakerCut);
}
imagepng($why, $dir . '/why-props.png', 6);
imagedestroy($why);
imagedestroy($dumbbell);
echo "Wrote why-props.png\n";

// Brand athlete panel (desaturated crop)
if ($athleteSrc) {
    $bw = 900;
    $bh = 1100;
    $out = imagecreatetruecolor($bw, $bh);
    imagecopyresampled($out, $athleteSrc, 0, 0, (int) (imagesx($athleteSrc) * 0.08), 0, $bw, $bh, (int) (imagesx($athleteSrc) * 0.7), imagesy($athleteSrc));
    imagefilter($out, IMG_FILTER_GRAYSCALE);
    imagefilter($out, IMG_FILTER_CONTRAST, -18);
    imagejpeg($out, $dir . '/brand-athlete.jpg', 88);
    imagedestroy($out);
    echo "Wrote brand-athlete.jpg\n";
}

$plate = draw_weight_plate(780);
imagepng($plate, $dir . '/brand-plate.png', 6);
imagedestroy($plate);
echo "Wrote brand-plate.png\n";

if ($shakerSrc) {
    imagedestroy($shakerSrc);
}
if ($wheySrc) {
    imagedestroy($wheySrc);
}
if ($athleteSrc) {
    imagedestroy($athleteSrc);
}

echo "Done\n";

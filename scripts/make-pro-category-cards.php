<?php
declare(strict_types=1);

/**
 * Builds Shop-By-Category cards with REAL catalog products on themed backgrounds.
 * Product sits upper-right; left side stays clear for HTML title/CTA overlay.
 *
 * Run: c:\xampp\php\php.exe -d extension=gd -d memory_limit=1G scripts/make-pro-category-cards.php
 */

$dir = dirname(__DIR__);
$outDir = $dir . '/assets/images/categories';
$catalog = $dir . '/assets/images/catalog';
if (!is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}

/** @var array<string, array{file:string,theme:array{0:int,1:int,2:int},glow:array{0:int,1:int,2:int}}> */
$map = [
    'whey-protein' => [
        'file' => 'img-045.webp',
        'theme' => [18, 10, 8],
        'glow' => [255, 75, 11],
    ],
    'creatine' => [
        'file' => 'img-015.webp',
        'theme' => [8, 14, 28],
        'glow' => [40, 140, 255],
    ],
    'pre-workout' => [
        'file' => 'img-004.webp',
        'theme' => [28, 8, 8],
        'glow' => [255, 40, 40],
    ],
    'bcaa' => [
        'file' => 'img-003.webp',
        'theme' => [8, 18, 32],
        'glow' => [50, 170, 255],
    ],
    'fat-burner' => [
        'file' => 'img-050.webp',
        'theme' => [28, 12, 4],
        'glow' => [255, 110, 20],
    ],
    'multivitamins' => [
        'file' => 'img-002.webp',
        'theme' => [18, 14, 6],
        'glow' => [255, 190, 40],
    ],
    'weight-gainer' => [
        'file' => 'img-006.webp',
        'theme' => [8, 12, 26],
        'glow' => [80, 150, 255],
    ],
    'shaker-bottles' => [
        'file' => 'img-020.webp',
        'theme' => [28, 12, 4],
        'glow' => [255, 90, 20],
    ],
];

function load_img(string $path): ?GdImage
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

function knockout_bg(GdImage $img): GdImage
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
            $max = max($r, $g, $b);
            $min = min($r, $g, $b);
            $chroma = $max - $min;
            // white / near-white studio backdrop
            if ($r > 246 && $g > 246 && $b > 246) {
                continue;
            }
            if ($r > 232 && $g > 232 && $b > 232 && $chroma < 18) {
                $avg = ($r + $g + $b) / 3;
                $a = (int) min(120, ($avg - 232) * 4.5);
                imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, $r, $g, $b, $a));
                continue;
            }
            imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, $r, $g, $b, 0));
        }
    }
    return $out;
}

function content_bounds(GdImage $img): array
{
    $w = imagesx($img);
    $h = imagesy($img);
    $minX = $w;
    $minY = $h;
    $maxX = 0;
    $maxY = 0;
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $rgba = imagecolorat($img, $x, $y);
            $a = ($rgba & 0x7F000000) >> 24;
            if ($a > 110) {
                continue;
            }
            if ($x < $minX) $minX = $x;
            if ($y < $minY) $minY = $y;
            if ($x > $maxX) $maxX = $x;
            if ($y > $maxY) $maxY = $y;
        }
    }
    if ($maxX <= $minX || $maxY <= $minY) {
        return [0, 0, $w, $h];
    }
    return [$minX, $minY, $maxX - $minX + 1, $maxY - $minY + 1];
}

function make_card(string $srcPath, string $destPath, array $theme, array $glow): bool
{
    $src = load_img($srcPath);
    if (!$src) {
        return false;
    }

    $sw = imagesx($src);
    $sh = imagesy($src);
    $mw = 720;
    $mh = (int) round($sh * ($mw / $sw));
    $small = imagecreatetruecolor($mw, $mh);
    imagecopyresampled($small, $src, 0, 0, 0, 0, $mw, $mh, $sw, $sh);
    imagedestroy($src);

    $cut = knockout_bg($small);
    imagedestroy($small);
    [$bx, $by, $bw, $bh] = content_bounds($cut);

    $W = 900;
    $H = 680;
    $canvas = imagecreatetruecolor($W, $H);
    imagealphablending($canvas, true);

    // vertical theme gradient
    for ($y = 0; $y < $H; $y++) {
        $t = $y / max(1, $H - 1);
        $r = (int) ($theme[0] + (8 * $t));
        $g = (int) ($theme[1] + (6 * $t));
        $b = (int) ($theme[2] + (4 * $t));
        imageline($canvas, 0, $y, $W, $y, imagecolorallocate($canvas, $r, $g, $b));
    }

    // soft glow behind product (upper-right)
    for ($rad = 260; $rad > 0; $rad -= 8) {
        $a = (int) min(118, 28 + (260 - $rad) * 0.28);
        imagefilledellipse(
            $canvas,
            620,
            250,
            $rad * 2,
            (int) ($rad * 1.7),
            imagecolorallocatealpha($canvas, $glow[0], $glow[1], $glow[2], $a)
        );
    }

    // secondary accent streak
    for ($i = 0; $i < 8; $i++) {
        $a = 100 + $i * 3;
        imageline(
            $canvas,
            480 + $i,
            40,
            880 + $i,
            220,
            imagecolorallocatealpha($canvas, $glow[0], $glow[1], $glow[2], min(120, $a))
        );
    }

    // scale product to sit upper-right, large
    $targetH = 560;
    $scale = $targetH / max(1, $bh);
    $tw = (int) round($bw * $scale);
    $th = (int) round($bh * $scale);
    if ($tw > 520) {
        $scale = 520 / $bw;
        $tw = (int) round($bw * $scale);
        $th = (int) round($bh * $scale);
    }

    $dx = $W - $tw - 18;
    $dy = (int) max(8, (int) (($H - $th) * 0.08));

    // soft ground shadow under product
    imagefilledellipse(
        $canvas,
        $dx + (int) ($tw * 0.52),
        $dy + $th - 8,
        (int) ($tw * 0.72),
        46,
        imagecolorallocatealpha($canvas, 0, 0, 0, 55)
    );

    $tmp = imagecreatetruecolor($tw, $th);
    imagealphablending($tmp, false);
    imagesavealpha($tmp, true);
    $clear = imagecolorallocatealpha($tmp, 0, 0, 0, 127);
    imagefilledrectangle($tmp, 0, 0, $tw, $th, $clear);
    imagealphablending($tmp, true);
    imagecopyresampled($tmp, $cut, 0, 0, $bx, $by, $tw, $th, $bw, $bh);
    imagecopy($canvas, $tmp, $dx, $dy, 0, 0, $tw, $th);
    imagedestroy($tmp);
    imagedestroy($cut);

    // left-side readability veil for HTML text
    for ($x = 0; $x < 430; $x++) {
        $t = $x / 430;
        $a = (int) (55 * (1 - $t));
        if ($a <= 0) {
            continue;
        }
        imageline($canvas, $x, 0, $x, $H, imagecolorallocatealpha($canvas, 0, 0, 0, 127 - $a));
    }

    if (function_exists('imagewebp')) {
        imagewebp($canvas, $destPath, 88);
    } else {
        imagepng($canvas, preg_replace('/\.webp$/', '.png', $destPath), 6);
    }
    imagedestroy($canvas);
    return true;
}

$created = 0;
foreach ($map as $slug => $cfg) {
    $src = $catalog . '/' . $cfg['file'];
    $dest = $outDir . '/pro-real-' . $slug . '.webp';
    if (!is_file($src)) {
        echo "FAIL {$slug} missing {$cfg['file']}\n";
        continue;
    }
    if (make_card($src, $dest, $cfg['theme'], $cfg['glow'])) {
        echo "OK {$slug} <- {$cfg['file']}\n";
        $created++;
    } else {
        echo "FAIL {$slug}\n";
    }
}

echo "Created {$created} real-product category cards\n";

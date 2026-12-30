<?php
declare(strict_types=1);

/**
 * Builds polished homepage product art from REAL catalog shots:
 * - float-*.png  → hero quicknav cutouts
 * - home-cat-*.webp → Shop By Category cards (product on right, left clear for text)
 *
 * Run: c:\xampp\php\php.exe -d extension=gd -d memory_limit=1G scripts/make-home-product-art.php
 */

$dir = dirname(__DIR__);
$catalog = $dir . '/assets/images/catalog';
$outDir = $dir . '/assets/images/categories';
if (!is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}

$map = [
    'whey-protein' => [
        'file' => 'bravo/p01-optimum-gold-standard-whey.webp',
        'float' => 'float-whey.png',
        'card' => 'home-cat-whey-protein.webp',
        'theme' => [14, 8, 6],
        'glow' => [255, 75, 11],
    ],
    'creatine' => [
        'file' => 'bravo/p04-on-micronized-creatine.webp',
        'float' => 'float-creatine.png',
        'card' => 'home-cat-creatine.webp',
        'theme' => [6, 12, 26],
        'glow' => [50, 140, 255],
    ],
    'pre-workout' => [
        'file' => 'bravo/p06-bsn-noxplode.webp',
        'float' => 'float-preworkout.png',
        'card' => 'home-cat-pre-workout.webp',
        'theme' => [26, 6, 8],
        'glow' => [255, 45, 45],
    ],
    'bcaa' => [
        'file' => 'bravo/p08-bpi-best-bcaa.png',
        'float' => null,
        'card' => 'home-cat-bcaa.webp',
        'theme' => [6, 16, 28],
        'glow' => [40, 170, 255],
    ],
    'fat-burner' => [
        'file' => 'bravo/p11-nutrex-lipo6-black.png',
        'float' => null,
        'card' => 'home-cat-fat-burner.webp',
        'theme' => [26, 10, 4],
        'glow' => [255, 120, 20],
    ],
    'multivitamins' => [
        'file' => 'bravo/p12-on-optimen.webp',
        'float' => 'float-vitamins.png',
        'card' => 'home-cat-multivitamins.webp',
        'theme' => [16, 12, 4],
        'glow' => [255, 190, 40],
    ],
    'weight-gainer' => [
        'file' => 'bravo/p24-on-serious-mass.webp',
        'float' => null,
        'card' => 'home-cat-weight-gainer.webp',
        'theme' => [6, 10, 24],
        'glow' => [70, 140, 255],
    ],
    'shaker-bottles' => [
        'file' => 'bravo/p32-fastforward-shaker.webp',
        'float' => 'float-shaker.png',
        'card' => 'home-cat-shaker-bottles.webp',
        'theme' => [24, 10, 4],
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
            $max = max($r, $g, $b);
            $min = min($r, $g, $b);
            $chroma = $max - $min;

            if ($r > 246 && $g > 246 && $b > 246) {
                continue;
            }
            if ($r > 230 && $g > 230 && $b > 230 && $chroma < 16) {
                $avg = ($r + $g + $b) / 3;
                $a = (int) min(115, ($avg - 230) * 4.2);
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
            if ($a > 108) {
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

function save_float_png(GdImage $cut, string $dest): void
{
    [$bx, $by, $bw, $bh] = content_bounds($cut);
    $pad = 18;
    $bx = max(0, $bx - $pad);
    $by = max(0, $by - $pad);
    $bw = min(imagesx($cut) - $bx, $bw + $pad * 2);
    $bh = min(imagesy($cut) - $by, $bh + $pad * 2);

    $targetH = 520;
    $scale = $targetH / max(1, $bh);
    $tw = (int) round($bw * $scale);
    $th = (int) round($bh * $scale);

    $out = imagecreatetruecolor($tw, $th);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    $clear = imagecolorallocatealpha($out, 0, 0, 0, 127);
    imagefilledrectangle($out, 0, 0, $tw, $th, $clear);
    imagealphablending($out, true);
    imagecopyresampled($out, $cut, 0, 0, $bx, $by, $tw, $th, $bw, $bh);
    imagepng($out, $dest, 6);
    imagedestroy($out);
}

function save_category_card(GdImage $cut, string $dest, array $theme, array $glow): void
{
    [$bx, $by, $bw, $bh] = content_bounds($cut);
    $W = 920;
    $H = 700;
    $canvas = imagecreatetruecolor($W, $H);
    imagealphablending($canvas, true);

    for ($y = 0; $y < $H; $y++) {
        $t = $y / max(1, $H - 1);
        $r = (int) ($theme[0] + 10 * $t);
        $g = (int) ($theme[1] + 8 * $t);
        $b = (int) ($theme[2] + 6 * $t);
        imageline($canvas, 0, $y, $W, $y, imagecolorallocate($canvas, $r, $g, $b));
    }

    for ($rad = 280; $rad > 0; $rad -= 7) {
        $a = (int) min(118, 24 + (280 - $rad) * 0.26);
        imagefilledellipse(
            $canvas,
            640,
            250,
            $rad * 2,
            (int) ($rad * 1.65),
            imagecolorallocatealpha($canvas, $glow[0], $glow[1], $glow[2], $a)
        );
    }

    $targetH = 560;
    $scale = $targetH / max(1, $bh);
    $tw = (int) round($bw * $scale);
    $th = (int) round($bh * $scale);
    if ($tw > 540) {
        $scale = 540 / $bw;
        $tw = (int) round($bw * $scale);
        $th = (int) round($bh * $scale);
    }

    $dx = $W - $tw - 24;
    $dy = (int) max(16, ($H - $th) * 0.1);

    imagefilledellipse(
        $canvas,
        $dx + (int) ($tw * 0.5),
        $dy + $th - 6,
        (int) ($tw * 0.7),
        44,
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

    for ($x = 0; $x < 440; $x++) {
        $t = $x / 440;
        $a = (int) (62 * (1 - $t));
        if ($a <= 0) {
            continue;
        }
        imageline($canvas, $x, 0, $x, $H, imagecolorallocatealpha($canvas, 0, 0, 0, 127 - $a));
    }

    if (function_exists('imagewebp')) {
        imagewebp($canvas, $dest, 90);
    } else {
        imagepng($canvas, preg_replace('/\.webp$/', '.png', $dest), 6);
    }
    imagedestroy($canvas);
}

$ok = 0;
foreach ($map as $slug => $cfg) {
    $srcPath = $catalog . '/' . $cfg['file'];
    $src = load_img($srcPath);
    if (!$src) {
        echo "FAIL {$slug} missing {$cfg['file']}\n";
        continue;
    }

    $sw = imagesx($src);
    $sh = imagesy($src);
    $mw = 780;
    $mh = (int) round($sh * ($mw / $sw));
    $small = imagecreatetruecolor($mw, $mh);
    imagecopyresampled($small, $src, 0, 0, 0, 0, $mw, $mh, $sw, $sh);
    imagedestroy($src);

    $cut = knockout_white($small);
    imagedestroy($small);

    if (!empty($cfg['float'])) {
        save_float_png($cut, $outDir . '/' . $cfg['float']);
        echo "FLOAT {$cfg['float']}\n";
    }

    save_category_card($cut, $outDir . '/' . $cfg['card'], $cfg['theme'], $cfg['glow']);
    echo "CARD  {$cfg['card']}\n";
    imagedestroy($cut);
    $ok++;
}

echo "Done: {$ok} categories\n";

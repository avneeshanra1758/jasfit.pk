<?php
declare(strict_types=1);

/**
 * Builds dark category-card images from catalog product shots.
 * Run: c:\xampp\php\php.exe -d extension=gd -d memory_limit=1G scripts/make-category-cards.php
 */

$dir = dirname(__DIR__);
$outDir = $dir . '/assets/images/categories';
$catalog = $dir . '/assets/images/catalog';
if (!is_dir($outDir)) {
    mkdir($outDir, 0755, true);
}

$map = [
    'whey-protein' => 'img-045.webp',   // ON Gold Standard group
    'creatine' => 'img-040.webp',        // performance powder tub visual
    'pre-workout' => 'img-004.webp',     // BSN N.O.-Xplode
    'bcaa' => 'img-003.webp',            // BSN AMINOx
    'fat-burner' => 'img-050.webp',      // Lipo-6 / fat burner stack
    'multivitamins' => 'img-002.webp',   // ON Opti-Men
    'weight-gainer' => 'img-006.webp',   // ON Serious Mass
    'shaker-bottles' => 'img-020.webp',  // shaker bottle
];

function load_img(string $path): ?GdImage
{
    if (!is_file($path)) return null;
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
            if ($r > 248 && $g > 248 && $b > 248) continue;
            if ($r > 238 && $g > 238 && $b > 238) {
                $a = (int) min(110, (($r + $g + $b) / 3 - 238) * 5);
                imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, $r, $g, $b, $a));
                continue;
            }
            imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, $r, $g, $b, 0));
        }
    }
    return $out;
}

function make_card(string $srcPath, string $destPath): bool
{
    $src = load_img($srcPath);
    if (!$src) return false;

    // Downscale for speed
    $sw = imagesx($src);
    $sh = imagesy($src);
    $mw = 640;
    $mh = (int) round($sh * ($mw / $sw));
    $small = imagecreatetruecolor($mw, $mh);
    imagecopyresampled($small, $src, 0, 0, 0, 0, $mw, $mh, $sw, $sh);
    imagedestroy($src);
    $cut = knockout_white($small);
    imagedestroy($small);

    $W = 800;
    $H = 640;
    $canvas = imagecreatetruecolor($W, $H);
    // dark gradient bg
    for ($y = 0; $y < $H; $y++) {
        $t = $y / max(1, $H - 1);
        $v = (int) (14 + $t * 10);
        imageline($canvas, 0, $y, $W, $y, imagecolorallocate($canvas, $v, $v, $v));
    }
    // soft orange glow top-right
    for ($r = 180; $r > 0; $r -= 6) {
        $a = (int) min(115, 20 + (180 - $r) * 0.4);
        imagefilledellipse($canvas, 620, 160, $r * 2, $r * 2, imagecolorallocatealpha($canvas, 255, 75, 11, $a));
    }

    $pw = imagesx($cut);
    $ph = imagesy($cut);
    $targetH = 480;
    $tw = (int) round($pw * ($targetH / $ph));
    $th = $targetH;
    $dx = (int) (($W - $tw) / 2) + 40;
    $dy = 40;

    // shadow
    imagefilledellipse($canvas, $dx + (int) ($tw / 2), $dy + $th - 10, (int) ($tw * 0.65), 40, imagecolorallocatealpha($canvas, 0, 0, 0, 70));

    $tmp = imagecreatetruecolor($tw, $th);
    imagealphablending($tmp, false);
    imagesavealpha($tmp, true);
    $t = imagecolorallocatealpha($tmp, 0, 0, 0, 127);
    imagefilledrectangle($tmp, 0, 0, $tw, $th, $t);
    imagealphablending($tmp, true);
    imagecopyresampled($tmp, $cut, 0, 0, 0, 0, $tw, $th, $pw, $ph);
    imagecopy($canvas, $tmp, $dx, $dy, 0, 0, $tw, $th);
    imagedestroy($tmp);
    imagedestroy($cut);

    // bottom fade for text overlay
    for ($y = (int) ($H * 0.55); $y < $H; $y++) {
        $t = ($y - $H * 0.55) / ($H * 0.45);
        $a = (int) (127 - min(105, $t * 110));
        imageline($canvas, 0, $y, $W, $y, imagecolorallocatealpha($canvas, 0, 0, 0, max(15, $a)));
    }

    if (function_exists('imagewebp')) {
        imagewebp($canvas, $destPath, 84);
    } else {
        imagepng($canvas, preg_replace('/\.webp$/', '.png', $destPath), 6);
    }
    imagedestroy($canvas);
    return true;
}

$created = 0;
foreach ($map as $slug => $file) {
    $src = $catalog . '/' . $file;
    $dest = $outDir . '/card-' . $slug . '.webp';
    if (make_card($src, $dest)) {
        echo "OK {$slug} <- {$file}\n";
        $created++;
    } else {
        echo "FAIL {$slug} missing {$file}\n";
    }
}

echo "Created {$created} category cards\n";

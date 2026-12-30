<?php
declare(strict_types=1);

/**
 * Knock out near-black backgrounds from float-*.jpg into transparent PNGs.
 * Run: c:\xampp\php\php.exe -d extension=gd -d memory_limit=512M scripts/make-float-cutouts.php
 */

$dir = dirname(__DIR__) . '/assets/images/categories';
$files = [
    'float-whey.jpg',
    'float-creatine.jpg',
    'float-preworkout.jpg',
    'float-vitamins.jpg',
    'float-shaker.jpg',
];

foreach ($files as $file) {
    $srcPath = $dir . '/' . $file;
    if (!is_file($srcPath)) {
        echo "MISS {$file}\n";
        continue;
    }
    $src = imagecreatefromjpeg($srcPath);
    if (!$src) {
        echo "FAIL read {$file}\n";
        continue;
    }

    $w = imagesx($src);
    $h = imagesy($src);
    $out = imagecreatetruecolor($w, $h);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    $clear = imagecolorallocatealpha($out, 0, 0, 0, 127);
    imagefilledrectangle($out, 0, 0, $w, $h, $clear);
    imagealphablending($out, true);

    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $rgb = imagecolorat($src, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            $lum = 0.299 * $r + 0.587 * $g + 0.114 * $b;
            $chroma = max($r, $g, $b) - min($r, $g, $b);

            // near-black studio backdrop
            if ($lum < 18 && $chroma < 14) {
                continue;
            }
            if ($lum < 32 && $chroma < 18) {
                $a = (int) min(110, (32 - $lum) * 5);
                imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, $r, $g, $b, $a));
                continue;
            }
            imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, $r, $g, $b, 0));
        }
    }
    imagedestroy($src);

    // crop to content
    $minX = $w;
    $minY = $h;
    $maxX = 0;
    $maxY = 0;
    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $rgba = imagecolorat($out, $x, $y);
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

    $dest = $dir . '/' . preg_replace('/\.jpg$/i', '.png', $file);
    if ($maxX > $minX && $maxY > $minY) {
        $pad = 8;
        $minX = max(0, $minX - $pad);
        $minY = max(0, $minY - $pad);
        $maxX = min($w - 1, $maxX + $pad);
        $maxY = min($h - 1, $maxY + $pad);
        $cw = $maxX - $minX + 1;
        $ch = $maxY - $minY + 1;
        $crop = imagecreatetruecolor($cw, $ch);
        imagealphablending($crop, false);
        imagesavealpha($crop, true);
        $c = imagecolorallocatealpha($crop, 0, 0, 0, 127);
        imagefilledrectangle($crop, 0, 0, $cw, $ch, $c);
        imagealphablending($crop, true);
        imagecopy($crop, $out, 0, 0, $minX, $minY, $cw, $ch);
        imagepng($crop, $dest, 6);
        imagedestroy($crop);
    } else {
        imagepng($out, $dest, 6);
    }
    imagedestroy($out);
    echo "OK {$dest}\n";
}

<?php
declare(strict_types=1);

/**
 * Builds a high-contrast header logo from logo.png
 * - keeps orange brand marks
 * - lifts dark charcoal marks (JS / bodybuilder / barbell) to bright silver/white
 * - sits on a black rounded plate
 *
 * Run: c:\xampp\php\php.exe -d extension=gd -d memory_limit=1G scripts/make-logo.php
 */

$srcPath = dirname(__DIR__) . '/logo.png';
if (!is_file($srcPath)) {
    fwrite(STDERR, "Missing logo.png\n");
    exit(1);
}

$src = imagecreatefrompng($srcPath);
if (!$src) {
    fwrite(STDERR, "Could not read logo.png\n");
    exit(1);
}

$sw = imagesx($src);
$sh = imagesy($src);

$tw = 1000;
$th = (int) round($sh * ($tw / $sw));
$work = imagecreatetruecolor($tw, $th);
imagealphablending($work, false);
imagesavealpha($work, true);
imagecopyresampled($work, $src, 0, 0, 0, 0, $tw, $th, $sw, $sh);
imagedestroy($src);

// Recolor for dark UI: charcoal -> white, orange stays, near-black stays black
for ($y = 0; $y < $th; $y++) {
    for ($x = 0; $x < $tw; $x++) {
        $rgb = imagecolorat($work, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        $lum = 0.299 * $r + 0.587 * $g + 0.114 * $b;
        $chroma = max($r, $g, $b) - min($r, $g, $b);

        // Orange brand color
        if ($r > $g + 28 && $r > $b + 28 && $r > 90) {
            $col = imagecolorallocate($work, min(255, $r + 8), max(0, $g - 2), max(0, $b - 2));
            imagesetpixel($work, $x, $y, $col);
            continue;
        }

        // Near-black background plate pixels
        if ($lum < 22 && $chroma < 20) {
            $col = imagecolorallocate($work, 0, 0, 0);
            imagesetpixel($work, $x, $y, $col);
            continue;
        }

        // Dark / mid charcoal logo artwork -> bright silver/white
        if ($lum < 150) {
            // brighter for darker source marks
            $lift = (int) max(210, min(255, 150 + (150 - $lum)));
            $col = imagecolorallocate($work, $lift, $lift, $lift);
            imagesetpixel($work, $x, $y, $col);
        }
    }
}

$padX = 22;
$padY = 14;
$outW = $tw + $padX * 2;
$outH = $th + $padY * 2;
$out = imagecreatetruecolor($outW, $outH);
imagealphablending($out, false);
imagesavealpha($out, true);
$transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
imagefilledrectangle($out, 0, 0, $outW, $outH, $transparent);

imagealphablending($out, true);
$black = imagecolorallocate($out, 0, 0, 0);
$radius = 26;
imagefilledellipse($out, $radius, $radius, $radius * 2, $radius * 2, $black);
imagefilledellipse($out, $outW - $radius - 1, $radius, $radius * 2, $radius * 2, $black);
imagefilledellipse($out, $radius, $outH - $radius - 1, $radius * 2, $radius * 2, $black);
imagefilledellipse($out, $outW - $radius - 1, $outH - $radius - 1, $radius * 2, $radius * 2, $black);
imagefilledrectangle($out, $radius, 0, $outW - $radius - 1, $outH - 1, $black);
imagefilledrectangle($out, 0, $radius, $outW - 1, $outH - $radius - 1, $black);
imagecopy($out, $work, $padX, $padY, 0, 0, $tw, $th);
imagedestroy($work);

$hh = 112;
$hw = (int) round($outW * ($hh / $outH));
$sm = imagecreatetruecolor($hw, $hh);
imagealphablending($sm, false);
imagesavealpha($sm, true);
$t2 = imagecolorallocatealpha($sm, 0, 0, 0, 127);
imagefilledrectangle($sm, 0, 0, $hw, $hh, $t2);
imagealphablending($sm, true);
imagecopyresampled($sm, $out, 0, 0, 0, 0, $hw, $hh, $outW, $outH);

$dir = dirname(__DIR__) . '/assets/images';
imagepng($sm, $dir . '/jsfit-logo.png', 6);
imagepng($sm, $dir . '/logo-header-sm.png', 6);
imagepng($out, $dir . '/logo-header.png', 6);

echo "Created high-contrast logo {$hw}x{$hh}\n";

imagedestroy($out);
imagedestroy($sm);

<?php
$src = __DIR__ . '/../assets/images/banners/deals-props.jpg';
$dst = __DIR__ . '/../assets/images/banners/deals-props.png';
if (!is_file($src)) {
    fwrite(STDERR, "Missing source: $src\n");
    exit(1);
}
$im = imagecreatefromjpeg($src);
if (!$im) {
    fwrite(STDERR, "Failed to read JPEG\n");
    exit(1);
}
$w = imagesx($im);
$h = imagesy($im);

$lumaAt = static function ($im, int $x, int $y): float {
    $rgb = imagecolorat($im, $x, $y);
    $r = ($rgb >> 16) & 0xFF;
    $g = ($rgb >> 8) & 0xFF;
    $b = $rgb & 0xFF;
    return (0.2126 * $r) + (0.7152 * $g) + (0.0722 * $b);
};

// Flood-fill background from edges where luma is very low.
$bg = array_fill(0, $w * $h, 0);
$queue = [];
$push = static function (int $x, int $y) use (&$queue, &$bg, $w, $h, $im, $lumaAt): void {
    if ($x < 0 || $y < 0 || $x >= $w || $y >= $h) {
        return;
    }
    $i = $y * $w + $x;
    if ($bg[$i]) {
        return;
    }
    if ($lumaAt($im, $x, $y) > 28) {
        return;
    }
    $bg[$i] = 1;
    $queue[] = [$x, $y];
};

for ($x = 0; $x < $w; $x++) {
    $push($x, 0);
    $push($x, $h - 1);
}
for ($y = 0; $y < $h; $y++) {
    $push(0, $y);
    $push($w - 1, $y);
}

$qi = 0;
while ($qi < count($queue)) {
    [$x, $y] = $queue[$qi++];
    $push($x + 1, $y);
    $push($x - 1, $y);
    $push($x, $y + 1);
    $push($x, $y - 1);
}

$out = imagecreatetruecolor($w, $h);
imagealphablending($out, false);
imagesavealpha($out, true);
$transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
imagefilledrectangle($out, 0, 0, $w, $h, $transparent);

for ($y = 0; $y < $h; $y++) {
    for ($x = 0; $x < $w; $x++) {
        $i = $y * $w + $x;
        if (!empty($bg[$i])) {
            continue;
        }
        $rgb = imagecolorat($im, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;
        // Soft edge near background
        $nearBg = false;
        foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dy]) {
            $nx = $x + $dx;
            $ny = $y + $dy;
            if ($nx < 0 || $ny < 0 || $nx >= $w || $ny >= $h) {
                continue;
            }
            if (!empty($bg[$ny * $w + $nx])) {
                $nearBg = true;
                break;
            }
        }
        $alpha = $nearBg ? 35 : 0;
        $col = imagecolorallocatealpha($out, $r, $g, $b, $alpha);
        imagesetpixel($out, $x, $y, $col);
    }
}

imagepng($out, $dst, 6);
imagedestroy($im);
imagedestroy($out);
echo "Wrote $dst (" . filesize($dst) . " bytes)\n";

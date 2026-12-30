Add-Type -AssemblyName System.Drawing

$srcPath = "c:\xampp\htdocs\jsfit\logo.png"
$src = [System.Drawing.Bitmap]::FromFile($srcPath)
$w = $src.Width
$h = $src.Height

function Test-IsBackground([System.Drawing.Color]$c) {
  $lum = 0.299 * $c.R + 0.587 * $c.G + 0.114 * $c.B
  $chroma = [Math]::Max($c.R, [Math]::Max($c.G, $c.B)) - [Math]::Min($c.R, [Math]::Min($c.G, $c.B))
  return ($lum -lt 34 -and $chroma -lt 32)
}

$bg = New-Object 'bool[,]' $w, $h
$q = New-Object System.Collections.Generic.Queue[int]
function Enqueue-Point([int]$x, [int]$y) {
  if ($x -lt 0 -or $y -lt 0 -or $x -ge $w -or $y -ge $h) { return }
  if ($bg[$x, $y]) { return }
  $c = $src.GetPixel($x, $y)
  if (-not (Test-IsBackground $c)) { return }
  $bg[$x, $y] = $true
  $q.Enqueue(($y * $w + $x))
}

Enqueue-Point 0 0
Enqueue-Point ($w - 1) 0
Enqueue-Point 0 ($h - 1)
Enqueue-Point ($w - 1) ($h - 1)
Enqueue-Point ([int]($w / 2)) 0
Enqueue-Point ([int]($w / 2)) ($h - 1)
Enqueue-Point 0 ([int]($h / 2))
Enqueue-Point ($w - 1) ([int]($h / 2))

while ($q.Count -gt 0) {
  $i = $q.Dequeue()
  $x = $i % $w
  $y = [int][Math]::Floor($i / $w)
  Enqueue-Point ($x + 1) $y
  Enqueue-Point ($x - 1) $y
  Enqueue-Point $x ($y + 1)
  Enqueue-Point $x ($y - 1)
}

$bmp = New-Object System.Drawing.Bitmap $w, $h, ([System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
$minX = $w; $minY = $h; $maxX = 0; $maxY = 0

for ($y = 0; $y -lt $h; $y++) {
  for ($x = 0; $x -lt $w; $x++) {
    $c = $src.GetPixel($x, $y)
    if ($bg[$x, $y]) {
      $bmp.SetPixel($x, $y, [System.Drawing.Color]::FromArgb(0, 0, 0, 0))
      continue
    }

    $r = [int]$c.R; $g = [int]$c.G; $b = [int]$c.B; $a = [int]$c.A
    if ($r -gt ($g + 26) -and $r -gt ($b + 26) -and $r -gt 80) {
      $nr = [Math]::Min(255, $r + 10)
      $bmp.SetPixel($x, $y, [System.Drawing.Color]::FromArgb(255, $nr, [Math]::Max(0, $g - 4), [Math]::Max(0, $b - 4)))
    } else {
      $bmp.SetPixel($x, $y, [System.Drawing.Color]::FromArgb(255, 255, 255, 255))
    }

    if ($x -lt $minX) { $minX = $x }
    if ($y -lt $minY) { $minY = $y }
    if ($x -gt $maxX) { $maxX = $x }
    if ($y -gt $maxY) { $maxY = $y }
  }
}

$pad = 14
$minX = [Math]::Max(0, $minX - $pad)
$minY = [Math]::Max(0, $minY - $pad)
$maxX = [Math]::Min($w - 1, $maxX + $pad)
$maxY = [Math]::Min($h - 1, $maxY + $pad)
$cw = $maxX - $minX + 1
$ch = $maxY - $minY + 1
$rect = New-Object System.Drawing.Rectangle $minX, $minY, $cw, $ch
$crop = $bmp.Clone($rect, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)

$targetH = 148
$targetW = [int][Math]::Round($cw * ($targetH / [double]$ch))
$resized = New-Object System.Drawing.Bitmap $targetW, $targetH, ([System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
$gfx = [System.Drawing.Graphics]::FromImage($resized)
$gfx.Clear([System.Drawing.Color]::Transparent)
$gfx.CompositingMode = [System.Drawing.Drawing2D.CompositingMode]::SourceOver
$gfx.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
$gfx.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::HighQuality
$gfx.DrawImage($crop, 0, 0, $targetW, $targetH)
$gfx.Dispose()

$outDir = "c:\xampp\htdocs\jsfit\assets\images"
$resized.Save((Join-Path $outDir "jsfit-logo.png"), [System.Drawing.Imaging.ImageFormat]::Png)
$resized.Save((Join-Path $outDir "logo-header-sm.png"), [System.Drawing.Imaging.ImageFormat]::Png)
$crop.Save((Join-Path $outDir "logo-header.png"), [System.Drawing.Imaging.ImageFormat]::Png)

$sampleJs = $resized.GetPixel([int]($targetW * 0.36), [int]($targetH * 0.42))
$sampleFit = $resized.GetPixel([int]($targetW * 0.62), [int]($targetH * 0.42))
$corner = $resized.GetPixel(2, 2)
Write-Host "size=$targetW x $targetH crop=$cw x $ch"
Write-Host "cornerA=$($corner.A) JS=$($sampleJs.A),$($sampleJs.R),$($sampleJs.G),$($sampleJs.B) FIT=$($sampleFit.A),$($sampleFit.R),$($sampleFit.G),$($sampleFit.B)"

$resized.Dispose()
$crop.Dispose()
$bmp.Dispose()
$src.Dispose()

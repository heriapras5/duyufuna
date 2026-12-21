<?php

/**
 * Memproses logo Zafar Group:
 *  - crop ke area lingkaran
 *  - menghapus latar di luar lingkaran (transparan, tepi anti-alias)
 *  - menyimpan PNG/WebP ukuran besar + favicon
 *
 * Pemakaian:
 *   php scripts/process-logo.php logo-zafar-source.png
 */

$input = $argv[1] ?? null;

if (!$input || !is_file($input)) {
    fwrite(STDERR, "File logo tidak ditemukan: " . ($input ?? '(kosong)') . PHP_EOL);
    fwrite(STDERR, "Pemakaian: php scripts/process-logo.php <path-logo>" . PHP_EOL);
    exit(1);
}

$root = dirname(__DIR__);
$storage = $root . '/storage/app/public/settings';
$publicImages = $root . '/public/images';

foreach ([$storage, $publicImages] as $dir) {
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        fwrite(STDERR, "Tidak bisa membuat folder: $dir" . PHP_EOL);
        exit(1);
    }
}

$info = getimagesize($input);
if ($info === false) {
    fwrite(STDERR, "Format gambar tidak dikenali." . PHP_EOL);
    exit(1);
}

$src = match ($info[2]) {
    IMAGETYPE_PNG => imagecreatefrompng($input),
    IMAGETYPE_JPEG => imagecreatefromjpeg($input),
    IMAGETYPE_WEBP => imagecreatefromwebp($input),
    default => null,
};

if (!$src) {
    fwrite(STDERR, "Gagal membuka gambar (dukung PNG/JPG/WebP)." . PHP_EOL);
    exit(1);
}

$w = imagesx($src);
$h = imagesy($src);

// Warna latar diambil dari sudut kiri-atas.
$corner = imagecolorat($src, 1, 1);
$bgR = ($corner >> 16) & 0xFF;
$bgG = ($corner >> 8) & 0xFF;
$bgB = $corner & 0xFF;

// Cari bounding box piksel yang berbeda dari warna latar (lingkaran putih).
$minX = $w;
$minY = $h;
$maxX = -1;
$maxY = -1;
$threshold = 40;

for ($y = 0; $y < $h; $y += 2) {
    for ($x = 0; $x < $w; $x += 2) {
        $rgb = imagecolorat($src, $x, $y);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;

        $diff = max(abs($r - $bgR), abs($g - $bgG), abs($b - $bgB));
        if ($diff > $threshold) {
            $minX = min($minX, $x);
            $minY = min($minY, $y);
            $maxX = max($maxX, $x);
            $maxY = max($maxY, $y);
        }
    }
}

if ($maxX < 0) {
    fwrite(STDERR, "Tidak menemukan objek pada gambar." . PHP_EOL);
    exit(1);
}

// Perluas sedikit agar tepi lingkaran tidak terpotong.
$pad = 2;
$minX = max(0, $minX - $pad);
$minY = max(0, $minY - $pad);
$maxX = min($w - 1, $maxX + $pad);
$maxY = min($h - 1, $maxY + $pad);

$cropW = $maxX - $minX + 1;
$cropH = $maxY - $minY + 1;
$size = max($cropW, $cropH);

$offsetX = $minX - (int) (($size - $cropW) / 2);
$offsetY = $minY - (int) (($size - $cropH) / 2);

// Kanvas transparan ukuran kotak.
$out = imagecreatetruecolor($size, $size);
imagealphablending($out, false);
imagesavealpha($out, true);
$transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
imagefilledrectangle($out, 0, 0, $size, $size, $transparent);

$radius = $size / 2;
$feather = 1.5;

for ($y = 0; $y < $size; $y++) {
    $srcY = $offsetY + $y;
    if ($srcY < 0 || $srcY >= $h) {
        continue;
    }

    for ($x = 0; $x < $size; $x++) {
        $srcX = $offsetX + $x;
        if ($srcX < 0 || $srcX >= $w) {
            continue;
        }

        $dx = $x + 0.5 - $radius;
        $dy = $y + 0.5 - $radius;
        $dist = sqrt($dx * $dx + $dy * $dy);

        if ($dist > $radius) {
            continue;
        }

        // Alpha 0..127 (127 = transparan) dengan tepi yang dihaluskan.
        if ($dist > $radius - $feather) {
            $alpha = (int) round(127 * (($dist - ($radius - $feather)) / $feather));
            $alpha = max(0, min(127, $alpha));
        } else {
            $alpha = 0;
        }

        $rgb = imagecolorat($src, $srcX, $srcY);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;

        $color = imagecolorallocatealpha($out, $r, $g, $b, $alpha);
        imagesetpixel($out, $x, $y, $color);
    }
}

function saveScaled(GdImage $image, int $size, string $path, string $type = 'png', int $quality = 92): void
{
    $canvas = imagecreatetruecolor($size, $size);
    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
    imagefilledrectangle($canvas, 0, 0, $size, $size, $transparent);

    imagecopyresampled($canvas, $image, 0, 0, 0, 0, $size, $size, imagesx($image), imagesy($image));

    $type === 'webp' ? imagewebp($canvas, $path, $quality) : imagepng($canvas, $path, 9);
    imagedestroy($canvas);
}

$logoPng = $storage . '/zafar-group-logo.png';
$logoWebp = $storage . '/zafar-group-logo.webp';
$favicon512 = $storage . '/zafar-group-favicon.png';
$fallbackPng = $publicImages . '/zafar-group-logo.png';

saveScaled($out, 1024, $logoPng);
saveScaled($out, 1024, $logoWebp, 'webp', 92);
saveScaled($out, 512, $favicon512);
saveScaled($out, 512, $fallbackPng);

// ICO berisi PNG 48/32/16 (didukung semua browser modern).
$icoSizes = [48, 32, 16];
$icoPngs = [];
foreach ($icoSizes as $s) {
    $tmp = sys_get_temp_dir() . "/zf-ico-$s.png";
    saveScaled($out, $s, $tmp);
    $icoPngs[$s] = file_get_contents($tmp);
    @unlink($tmp);
}

$ico = pack('vvv', 0, 1, count($icoSizes));
$offset = 6 + (16 * count($icoSizes));
foreach ($icoSizes as $s) {
    $data = $icoPngs[$s];
    $ico .= pack('CCCCvvVV', $s, $s, 0, 0, 1, 32, strlen($data), $offset);
    $offset += strlen($data);
}
foreach ($icoSizes as $s) {
    $ico .= $icoPngs[$s];
}
file_put_contents($root . '/public/favicon.ico', $ico);

// Perbarui setting logo bila database tersedia.
try {
    require $root . '/vendor/autoload.php';
    $app = require $root . '/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

    $setting = App\Models\Setting::first();
    if ($setting) {
        $setting->logo = 'settings/zafar-group-logo.webp';
        $setting->favicon = 'settings/zafar-group-favicon.png';
        $setting->save();
        echo "Setting logo & favicon diperbarui." . PHP_EOL;
    }
} catch (Throwable $e) {
    echo "Lewati update database: " . $e->getMessage() . PHP_EOL;
}

imagedestroy($src);
imagedestroy($out);

echo "Logo dibuat:" . PHP_EOL;
echo " - storage/app/public/settings/zafar-group-logo.png" . PHP_EOL;
echo " - storage/app/public/settings/zafar-group-logo.webp" . PHP_EOL;
echo " - storage/app/public/settings/zafar-group-favicon.png" . PHP_EOL;
echo " - public/images/zafar-group-logo.png" . PHP_EOL;
echo " - public/favicon.ico" . PHP_EOL;

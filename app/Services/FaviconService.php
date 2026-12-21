<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class FaviconService
{
    public function refresh(): bool
    {
        $setting = Setting::first();
        $path = $setting?->logo ?: $setting?->favicon;

        if (! $path || ! Storage::disk('public')->exists($path)) {
            return false;
        }

        $source = Storage::disk('public')->path($path);
        $info = @getimagesize($source);

        if (! $info) {
            return false;
        }

        $src = match ($info['mime'] ?? '') {
            'image/png' => @imagecreatefrompng($source),
            'image/webp' => @imagecreatefromwebp($source),
            'image/jpeg' => @imagecreatefromjpeg($source),
            default => false,
        };

        if (! $src) {
            return false;
        }

        imagesavealpha($src, true);

        $sw = imagesx($src);
        $sh = imagesy($src);

        // Ambil emblem di tengah saja, bukan logo utuh dengan tulisan.
        $side = (int) round(min($sw, $sh) * 0.46);
        $srcX = (int) round(($sw - $side) / 2);
        $srcY = (int) round($sh * 0.12);

        $canvas = imagecreatetruecolor(256, 256);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, 255, 255, $transparent);
        imagecopyresampled($canvas, $src, 0, 0, $srcX, $srcY, 256, 256, $side, $side);

        ob_start();
        imagepng($canvas, null, 9);
        $png = ob_get_clean();

        $faviconPath = 'settings/favicon-zafar.png';
        Storage::disk('public')->put($faviconPath, $png);

        $setting->favicon = $faviconPath;
        $setting->save();

        $sizes = [16, 32, 48];
        $images = [];

        foreach ($sizes as $size) {
            $dst = imagecreatetruecolor($size, $size);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $size, $size, $transparent);
            imagecopyresampled($dst, $canvas, 0, 0, 0, 0, $size, $size, 256, 256);

            ob_start();
            imagepng($dst, null, 9);
            $images[$size] = ob_get_clean();
            imagedestroy($dst);
        }

        imagedestroy($canvas);
        imagedestroy($src);

        $ico = pack('vvv', 0, 1, count($sizes));
        $offset = 6 + 16 * count($sizes);

        foreach ($sizes as $size) {
            $data = $images[$size];
            $ico .= pack('CCCCvvVV', $size, $size, 0, 0, 1, 32, strlen($data), $offset);
            $offset += strlen($data);
        }

        foreach ($sizes as $size) {
            $ico .= $images[$size];
        }

        file_put_contents(public_path('favicon.ico'), $ico);

        return true;
    }
}

<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Lagrer opplastede bilder utenfor public/. Bildet tegnes på nytt, slik at
 * GPS-posisjon og annen skjult informasjon fra mobilen ikke følger med.
 */
class ImageStore
{
    public const RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=6000,max_height=6000'];

    public static function save(UploadedFile $file, string $folder, int $max = 1600): string
    {
        // Et stort mobilbilde trenger mer minne enn standardgrensen.
        ini_set('memory_limit', '512M');

        $source = @imagecreatefromstring($file->getContent());
        if (! $source) {
            throw ValidationException::withMessages(['image' => 'Bildet kunne ikke leses. Prøv en annen fil.']);
        }

        if (function_exists('exif_read_data') && $file->getMimeType() === 'image/jpeg') {
            $angle = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($file->getRealPath())['Orientation'] ?? 0] ?? 0;
            $source = $angle ? imagerotate($source, $angle, 0) : $source;
        }

        [$w, $h] = [imagesx($source), imagesy($source)];
        $scale = min(1, $max / max($w, $h));
        [$nw, $nh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];
        $target = imagecreatetruecolor($nw, $nh);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($target, null, 84);
        $path = $folder.'/'.Str::random(40).'.jpg';
        Storage::disk('local')->put($path, ob_get_clean());

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }

    public static function response(?string $path)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=300']);
    }
}

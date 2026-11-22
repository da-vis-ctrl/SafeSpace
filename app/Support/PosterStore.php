<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves an event poster safely.
 *
 * SECURITY / PRIVACY: the upload is never stored as it arrived. It is decoded and re-drawn as a plain JPEG,
 * which drops hidden data (GPS location, camera details, anything tacked on to the file) and means only a real
 * picture can get through. The copy is saved on the PRIVATE disk under a random name and is only served by a route
 * that checks who may see the event, so a pending poster can't be reached by guessing a link.
 */
final class PosterStore
{
    private const TYPES = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];
    private const MAX_PIXELS = 25_000_000;   // refuse huge images before decoding them (memory protection)
    private const MIN_EDGE = 200;

    /** Can this server process images? (Needs PHP's GD extension.) */
    public static function available(): bool
    {
        return function_exists('imagecreatefromstring') && function_exists('imagejpeg');
    }

    /** @return string the stored path on the private disk, e.g. posters/01k....jpg */
    public static function store(UploadedFile $file): string
    {
        if (! self::available()) {
            throw ValidationException::withMessages(['poster' => 'Posters can\'t be processed on this server yet. Please post the event without a poster.']);
        }

        $bytes = @file_get_contents($file->getRealPath());
        $info = $bytes === false ? false : @getimagesizefromstring($bytes);

        if ($info === false || ! in_array($info[2], self::TYPES, true)) {
            throw ValidationException::withMessages(['poster' => 'The poster must be a JPG, PNG or WebP picture.']);
        }

        [$width, $height] = $info;

        if ($width < self::MIN_EDGE || $height < self::MIN_EDGE) {
            throw ValidationException::withMessages(['poster' => 'The poster is too small. Use a picture at least ' . self::MIN_EDGE . ' pixels on each side.']);
        }

        if ($width * $height > self::MAX_PIXELS) {
            throw ValidationException::withMessages(['poster' => 'The poster picture is too large. Please use a smaller one.']);
        }

        $source = @imagecreatefromstring($bytes);

        if ($source === false) {
            throw ValidationException::withMessages(['poster' => 'That picture could not be read. Try saving it again as a JPG or PNG.']);
        }

        // Shrink to the allowed size, then flatten onto white (JPEG has no see-through parts).
        $edge = (int) config('safespace.events.poster_max_edge', 1200);
        $scale = min(1, $edge / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 84);
        $jpeg = (string) ob_get_clean();

        $path = 'posters/' . Str::lower((string) Str::ulid()) . '.jpg';
        Storage::disk('local')->put($path, $jpeg);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('local')->delete($path);
        }
    }
}

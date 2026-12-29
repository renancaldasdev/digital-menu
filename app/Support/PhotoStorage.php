<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Saves photos small and without the metadata (such as the location) that phones add. */
class PhotoStorage
{
    private const MAX_SIDE = 1200;

    /** Decoding takes about 4 bytes of memory per pixel. */
    private const MAX_PIXELS = 20_000_000;

    public const MESSAGE = 'Use uma foto JPG, PNG ou WebP de até 5 MB.';

    /** @return list<mixed> validation rules of an optional photo */
    public static function rules(): array
    {
        return ['bail', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', self::fitsInMemory(...)];
    }

    private static function fitsInMemory(string $attribute, mixed $value, Closure $fail): void
    {
        [$width, $height] = ($value instanceof UploadedFile ? @getimagesize($value->getPathname()) : false) ?: [0, 0];

        if ($width * $height > self::MAX_PIXELS) {
            $fail('Use uma foto com resolução menor, de até 20 megapixels.');
        }
    }

    /** @return string path in the public disk */
    public static function store(UploadedFile $file, string $field, string $folder): string
    {
        $image = @imagecreatefromstring($file->getContent());

        if ($image !== false) {
            $scale = min(1, self::MAX_SIDE / max(imagesx($image), imagesy($image)));
            $image = imagescale($image, max(1, (int) round(imagesx($image) * $scale)), max(1, (int) round(imagesy($image) * $scale)));
        }

        if ($image !== false) {
            // Phones save the photo sideways and only note the rotation in the metadata.
            $metadata = $file->getMimeType() === 'image/jpeg' ? @exif_read_data($file->getPathname()) : false;
            $image = match (is_array($metadata) ? ($metadata['Orientation'] ?? 1) : 1) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => $image,
            };
        }

        if ($image === false) {
            throw ValidationException::withMessages([$field => 'Não foi possível ler esta foto. Tente outra.']);
        }

        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, 80);
        $path = $folder.'/'.Str::random(40).'.webp';
        Storage::disk('public')->put($path, (string) ob_get_clean());

        return $path;
    }
}

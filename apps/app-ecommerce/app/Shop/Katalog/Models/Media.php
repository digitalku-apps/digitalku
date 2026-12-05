<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Models;

use Digitalku\Core\UI\MediaPicker;
use Illuminate\Support\Facades\Storage;

/** Image fields hold either a stored path (our disk) or a media-library URL. */
final class Media
{
    public static function url(?string $value, string $disk): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return MediaPicker::isUrl($value) ? $value : Storage::disk($disk)->url($value);
    }

    /** Remove an uploaded file we own (media-library URLs stay). */
    public static function delete(?string $value, string $disk): void
    {
        if ($value !== null && $value !== '' && ! MediaPicker::isUrl($value)) {
            Storage::disk($disk)->delete($value);
        }
    }
}

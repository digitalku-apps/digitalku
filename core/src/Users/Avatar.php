<?php

declare(strict_types=1);

namespace Digitalku\Core\Users;

use Illuminate\Support\Facades\Storage;

/** Profile photo stored on the public disk under avatars/. */
final class Avatar
{
    public const string DISK = 'public';

    public const string DIRECTORY = 'avatars';

    public static function url(mixed $user): ?string
    {
        $path = is_object($user) ? data_get($user, 'avatar_path') : null;

        return is_string($path) && $path !== '' ? Storage::disk(self::DISK)->url($path) : null;
    }

    public static function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\Support;

/**
 * Largest file one upload may have: the smallest of PHP's upload_max_filesize,
 * post_max_size and Livewire's temporary-upload "max" rule. Shown to the browser
 * so too-large files are refused with a clear message instead of failing silently.
 */
final class UploadLimit
{
    /** Livewire's default temporary upload rule: max:12288 (KB). */
    private const int LIVEWIRE_DEFAULT_KB = 12288;

    public static function bytes(): int
    {
        $limits = array_filter([
            self::iniBytes((string) ini_get('upload_max_filesize')),
            self::iniBytes((string) ini_get('post_max_size')),
            self::livewireBytes(),
        ], fn (int $bytes) => $bytes > 0);

        return $limits === [] ? 0 : min($limits);
    }

    /** "12 MB" style label for messages. */
    public static function label(): string
    {
        $bytes = self::bytes();

        return $bytes >= 1048576 ? round($bytes / 1048576, 1).' MB' : max(1, (int) round($bytes / 1024)).' KB';
    }

    public static function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return 0;
        }
        $number = (float) $value;

        return (int) match (strtolower(substr($value, -1))) {
            'g' => $number * 1073741824,
            'm' => $number * 1048576,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private static function livewireBytes(): int
    {
        $rules = config('livewire.temporary_file_upload.rules');
        $rules = is_string($rules) ? explode('|', $rules) : (is_array($rules) ? $rules : ['max:'.self::LIVEWIRE_DEFAULT_KB]);
        foreach ($rules as $rule) {
            if (is_string($rule) && str_starts_with($rule, 'max:')) {
                return (int) substr($rule, 4) * 1024;
            }
        }

        return 0;
    }
}

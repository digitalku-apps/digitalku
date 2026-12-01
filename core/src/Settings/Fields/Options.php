<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings\Fields;

use Spatie\Permission\Models\Role;

/**
 * Reusable option lists for setting fields.
 */
final class Options
{
    /** @return array<string, string> */
    public static function locales(): array
    {
        return ['id' => 'Bahasa Indonesia', 'en' => 'English', 'ar' => 'العربية'];
    }

    /** @return array<string, string> */
    public static function dateFormats(): array
    {
        return [
            'd/m/Y' => '31/12/2026',
            'd-m-Y' => '31-12-2026',
            'Y-m-d' => '2026-12-31',
            'm/d/Y' => '12/31/2026',
            'd M Y' => '31 Dec 2026',
            'd F Y' => '31 December 2026',
        ];
    }

    /** @return array<string, string> Google Fonts */
    public static function fonts(): array
    {
        $fonts = ['Public Sans', 'Inter', 'Plus Jakarta Sans', 'Poppins', 'Roboto', 'Open Sans', 'Lato', 'Nunito',
            'Nunito Sans', 'Montserrat', 'Source Sans 3', 'Work Sans', 'DM Sans', 'Manrope', 'Figtree', 'Outfit',
            'Rubik', 'Merriweather', 'Lora', 'Noto Sans'];

        return array_combine($fonts, $fonts);
    }

    /** @return array<string, string> */
    public static function roles(): array
    {
        try {
            return Role::query()->orderBy('name')->pluck('name', 'name')->all();
        } catch (\Throwable) {
            return [];
        }
    }
}

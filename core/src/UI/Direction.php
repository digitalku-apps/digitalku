<?php

declare(strict_types=1);

namespace Digitalku\Core\UI;

use Digitalku\Core\Localization\Locales;

final class Direction
{
    public static function for(?string $locale = null): string
    {
        return Locales::isRtl($locale) ? 'rtl' : 'ltr';
    }
}

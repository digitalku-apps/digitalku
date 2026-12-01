<?php

declare(strict_types=1);

namespace Digitalku\Core\Localization;

/**
 * Emails and notifications go out in the recipient's language.
 * Use on a model that implements Illuminate\Contracts\Translation\HasLocalePreference.
 */
trait PrefersLocale
{
    public function preferredLocale(): string
    {
        return Locales::resolve(preference('language.default.locale', $this));
    }
}

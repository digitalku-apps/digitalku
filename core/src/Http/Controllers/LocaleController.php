<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers;

use Digitalku\Core\Http\Middleware\SetAdminLocale;
use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Settings\Preferences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Language switcher of the admin top bar and auth pages. */
class LocaleController
{
    public function __invoke(Request $request, Preferences $preferences): RedirectResponse
    {
        $locale = (string) $request->input('locale');
        abort_unless(Locales::isActive($locale), 422);

        $request->session()->put(SetAdminLocale::SESSION_KEY, $locale);

        if (($user = $request->user()) !== null) {
            $locale === Locales::default()
                ? $preferences->forget($user, 'language.default.locale')
                : $preferences->set($user, 'language.default.locale', $locale);
        }

        return back();
    }
}

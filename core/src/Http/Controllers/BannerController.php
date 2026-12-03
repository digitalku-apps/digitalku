<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Hides a dismissible banner for the rest of the session. */
class BannerController
{
    public function hide(Request $request, string $key): RedirectResponse
    {
        $hidden = (array) $request->session()->get('dk.banners.hidden', []);
        $request->session()->put('dk.banners.hidden', array_values(array_unique([...$hidden, $key])));

        return back();
    }
}

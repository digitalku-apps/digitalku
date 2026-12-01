<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers\Profile;

use Digitalku\Core\Settings\Preferences;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Light / dark toggle in the top bar → saved as the user's preference. */
class ThemeModeController
{
    public function __invoke(Request $request, Preferences $preferences): JsonResponse
    {
        $mode = $request->validate(['mode' => ['required', 'in:light,dark,system']])['mode'];
        $user = $request->user();
        abort_if($user === null, 401);

        $preferences->set($user, 'branding.colors.mode', $mode);

        return response()->json(['mode' => $mode]);
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\Http\Controllers\Theme;

use Digitalku\Core\Theme\ThemeException;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Http\RedirectResponse;

/** Preview a theme only for the current admin (session), without changing it for visitors. */
final class ThemePreviewController
{
    public function start(ThemeManager $themes, string $theme): RedirectResponse
    {
        abort_unless($themes->canManage(), 403);

        try {
            $themes->startPreview($theme);
        } catch (ThemeException $e) {
            return back()->withErrors(['theme' => $e->getMessage()]);
        }

        return redirect()->to(url('/'));
    }

    public function stop(ThemeManager $themes): RedirectResponse
    {
        $themes->stopPreview();

        return redirect()->route('dk.admin.settings', ['category' => 'appearance']);
    }
}

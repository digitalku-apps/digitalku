<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth;

use Digitalku\Core\UI\Banner;
use Digitalku\Core\UI\BannerRegistry;

/** Yellow banner while 2FA is off (users whose role does not require it). */
final class TwoFactorBanner
{
    public static function register(BannerRegistry $banners): void
    {
        $banners->add('two-factor', function (): ?Banner {
            $user = auth()->user();

            if ($user === null
                || ! method_exists($user, 'hasTwoFactorEnabled') || $user->hasTwoFactorEnabled()
                || session('dk.2fa.banner_hidden') || Impersonation::active()) {
                return null;
            }

            return new Banner(
                message: __('dk::auth.two_factor.banner'),
                type: 'warning',
                actionLabel: __('dk::auth.two_factor.enable'),
                actionUrl: route('dk.2fa.setup'),
                dismissUrl: route('dk.2fa.banner.hide'),
            );
        }, priority: 50);
    }
}

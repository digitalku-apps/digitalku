<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth;

use Digitalku\Core\UI\Banner;
use Digitalku\Core\UI\BannerRegistry;

/** Permanent red banner while logged in as someone else. */
final class ImpersonationBanner
{
    public static function register(BannerRegistry $banners): void
    {
        $banners->add('impersonation', function (): ?Banner {
            if (! Impersonation::active()) {
                return null;
            }

            return new Banner(
                message: __('dk::impersonate.banner', ['name' => (string) auth()->user()?->getAttribute('name')]),
                type: 'danger',
                actionLabel: __('dk::impersonate.stop'),
                actionUrl: route('dk.admin.impersonate.stop'),
                actionMethod: 'post',
            );
        }, priority: 1);
    }
}

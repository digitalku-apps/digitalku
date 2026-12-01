<?php

declare(strict_types=1);

namespace Digitalku\Core\Attribution;

use Digitalku\Core\UI\Banner;
use Digitalku\Core\UI\BannerRegistry;
use Throwable;

/** Red admin banner while the credit is missing somewhere. */
final class AttributionBanner
{
    public static function register(BannerRegistry $banners): void
    {
        $banners->add('attribution', function (): ?Banner {
            try {
                $violations = Attribution::violations();
            } catch (Throwable) {
                return null;
            }
            if ($violations === []) {
                return null;
            }

            $first = reset($violations);
            $message = $first['deadline']->isPast()
                ? __('dk::attribution.banner_blocked', ['page' => $first['url']])
                : __('dk::attribution.banner', ['page' => $first['url'], 'time' => $first['deadline']->translatedFormat('j F Y, H:i')]);

            return new Banner(message: $message, type: 'danger', actionLabel: __('dk::attribution.learn_more'), actionUrl: route('dk.admin.about'));
        }, priority: 10);
    }
}

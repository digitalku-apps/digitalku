<?php

declare(strict_types=1);

namespace Digitalku\Core\System;

use Digitalku\Core\Localization\Locales;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

/** Maintenance mode from Settings → System (spec 09 §7). Admin keeps working. */
final class Maintenance
{
    public static function enabled(): bool
    {
        return (bool) setting('system.maintenance.enabled', false);
    }

    public static function title(): string
    {
        return self::translated('title') ?? __('dk::system.maintenance.default_title');
    }

    public static function message(): string
    {
        return self::translated('message') ?? __('dk::system.maintenance.default_message');
    }

    public static function eta(): ?Carbon
    {
        $eta = setting('system.maintenance.eta');
        try {
            return filled($eta) ? Carbon::parse((string) $eta) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** @return list<string> IPs / CIDR ranges that still see the frontend */
    public static function allowedIps(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', (string) setting('system.maintenance.allowed_ips', '')) ?: [])));
    }

    /** Admin pages, login, Livewire, theme assets and allowed visitors pass. */
    public static function bypasses(Request $request): bool
    {
        $admin = trim((string) config('dk.admin.prefix', 'admin'), '/');
        if ($request->is($admin, $admin.'/*', 'livewire*', '_theme/*', 'up')) {
            return true;
        }

        $ips = self::allowedIps();
        if ($ips !== [] && IpUtils::checkIp((string) $request->ip(), $ips)) {
            return true;
        }

        $user = $request->user();

        return $user !== null && $user->can('dk.maintenance.bypass');
    }

    private static function translated(string $field): ?string
    {
        $value = setting('system.maintenance.'.$field);
        if (is_string($value)) {
            return filled($value) ? $value : null;
        }
        if (! is_array($value)) {
            return null;
        }

        $text = $value[app()->getLocale()] ?? $value[Locales::default()] ?? reset($value);

        return is_string($text) && $text !== '' ? $text : null;
    }
}

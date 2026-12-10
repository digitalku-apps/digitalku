<?php

declare(strict_types=1);

namespace Digitalku\Core\Attribution;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Auth\Users;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * "Powered by Digitalku" credit required by the license (AGPL-3.0 §7(b), see
 * LICENSE and docs/license-attribution.md). Rendered by core on every web page.
 *
 * Pages are checked for the credit per area (admin / site). A missing credit
 * shows a banner and notifies Super Admins; after GRACE_DAYS that area answers
 * 503 until the credit is back, then it recovers by itself.
 */
final class Attribution
{
    public const TEXT = 'Powered by';

    public const NAME = 'Digitalku';

    public const URL = 'https://www.digitalku.com';

    public const GRACE_DAYS = 3;

    public const AREAS = ['admin', 'site'];

    private const KEY = 'system.attribution.';

    /** Credit element as rendered by <x-dk::credit />. */
    public static function present(string $html): bool
    {
        return preg_match('~<[^>]*\bdata-dk-credit\b[^>]*>\s*Powered by\s*<a\b[^>]*\bhref="https://(?:www\.)?digitalku\.com/?"[^>]*>\s*Digitalku\s*</a>~i', $html) === 1;
    }

    public static function area(Request $request): string
    {
        $path = $request->path();
        if ($request->is('livewire*')) {
            $path = ltrim((string) parse_url((string) $request->headers->get('referer'), PHP_URL_PATH), '/');
        }
        $admin = trim((string) config('dk.admin.prefix', 'admin'), '/');

        return $path === $admin || str_starts_with($path, $admin.'/') ? 'admin' : 'site';
    }

    /** @return array{since: Carbon, deadline: Carbon, url: string}|null */
    public static function violation(string $area): ?array
    {
        $data = settings()->stored()[self::KEY.$area] ?? null;
        if (! is_array($data) || ! is_int($data['since'] ?? null)) {
            return null;
        }
        $since = Carbon::createFromTimestamp($data['since']);

        return ['since' => $since, 'deadline' => $since->copy()->addDays(self::GRACE_DAYS), 'url' => (string) ($data['url'] ?? '')];
    }

    public static function isBlocked(string $area): bool
    {
        $violation = self::violation($area);

        return $violation !== null && $violation['deadline']->isPast();
    }

    /** @return array<string, array{since: Carbon, deadline: Carbon, url: string}> */
    public static function violations(): array
    {
        return array_filter(array_combine(self::AREAS, array_map(self::violation(...), self::AREAS)));
    }

    public static function missing(string $area, string $url): void
    {
        if (self::violation($area) !== null) {
            return;
        }

        settings()->set(self::KEY.$area, ['since' => now()->getTimestamp(), 'url' => $url]);
        Audit::record('attribution.missing', properties: ['area' => $area, 'url' => $url]);

        try {
            $admins = (new (Users::model()))->newQuery()
                ->whereHas('roles', fn ($q) => $q->where('name', PermissionRegistry::SUPER_ADMIN))->get();
            Notification::send($admins, new AttributionMissing($area, $url, now()->addDays(self::GRACE_DAYS)));
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function restored(string $area): void
    {
        if (self::violation($area) === null) {
            return;
        }

        settings()->forget(self::KEY.$area);
        settings()->forget(self::KEY.$area.'_blocked');
        Audit::record('attribution.restored', properties: ['area' => $area]);
    }

    /** Audit the first 503 of an area (once per violation). */
    public static function blockedServed(string $area): void
    {
        if (array_key_exists(self::KEY.$area.'_blocked', settings()->stored())) {
            return;
        }
        settings()->set(self::KEY.$area.'_blocked', true);
        Audit::record('attribution.blocked', properties: ['area' => $area]);
    }
}

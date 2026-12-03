<?php

declare(strict_types=1);

namespace Digitalku\Core\UI;

use Closure;

/**
 * System banners shown above the admin content (impersonation, maintenance,
 * demo mode, ...). Each resolver returns a Banner or null. A banner made with
 * dismissUrl(key) can be hidden by the user for the rest of the session.
 */
class BannerRegistry
{
    /** @var array<string, array{priority: int, resolver: Closure(): ?Banner}> */
    private array $resolvers = [];

    /** @param Closure(): ?Banner $resolver Lower priority shows first. */
    public function add(string $key, Closure $resolver, int $priority = 100): self
    {
        $this->resolvers[$key] = ['priority' => $priority, 'resolver' => $resolver];

        return $this;
    }

    public function remove(string $key): self
    {
        unset($this->resolvers[$key]);

        return $this;
    }

    /** URL that hides the banner with this key for the current session. */
    public static function dismissUrl(string $key): string
    {
        return route('dk.banners.hide', $key);
    }

    /** @return list<Banner> */
    public function active(): array
    {
        $resolvers = $this->resolvers;
        uasort($resolvers, fn (array $a, array $b) => $a['priority'] <=> $b['priority']);
        $hidden = (array) session('dk.banners.hidden', []);

        $banners = [];
        foreach ($resolvers as $key => $entry) {
            if (in_array($key, $hidden, true)) {
                continue;
            }

            $banner = ($entry['resolver'])();

            if ($banner instanceof Banner) {
                $banners[] = $banner;
            }
        }

        return $banners;
    }
}

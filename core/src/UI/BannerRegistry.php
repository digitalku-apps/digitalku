<?php

declare(strict_types=1);

namespace Digitalku\Core\UI;

use Closure;

/**
 * System banners shown above the admin content (impersonation, maintenance,
 * 2FA not enabled, demo mode, ...). Each resolver returns a Banner or null.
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

    /** @return list<Banner> */
    public function active(): array
    {
        $resolvers = $this->resolvers;
        uasort($resolvers, fn (array $a, array $b) => $a['priority'] <=> $b['priority']);

        $banners = [];
        foreach ($resolvers as $entry) {
            $banner = ($entry['resolver'])();

            if ($banner instanceof Banner) {
                $banners[] = $banner;
            }
        }

        return $banners;
    }
}

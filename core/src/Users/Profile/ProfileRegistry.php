<?php

declare(strict_types=1);

namespace Digitalku\Core\Users\Profile;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Extra sections on the profile page, contributed by modules
 * (e.g. module-api: personal API tokens).
 *
 *   $profile->section('api-tokens', 'api::profile.tokens', order: 50, visible: fn ($user) => $user->can('api.tokens.create'));
 *
 * The view receives $user. For a Livewire component use a view that contains <livewire:... />.
 */
class ProfileRegistry
{
    /** @var array<string, array{view: string, order: int, visible: (Closure(Authenticatable): bool)|null}> */
    private array $sections = [];

    /** @param  (Closure(Authenticatable): bool)|null  $visible */
    public function section(string $key, string $view, int $order = 100, ?Closure $visible = null): self
    {
        $this->sections[$key] = ['view' => $view, 'order' => $order, 'visible' => $visible];

        return $this;
    }

    public function remove(string $key): self
    {
        unset($this->sections[$key]);

        return $this;
    }

    /** @return array<string, string> key => view, sorted, visible to the user */
    public function for(Authenticatable $user): array
    {
        $sections = array_filter($this->sections, fn (array $s) => $s['visible'] === null || ($s['visible'])($user));
        uasort($sections, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        return array_map(fn (array $s) => $s['view'], $sections);
    }
}

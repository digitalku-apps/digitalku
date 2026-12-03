<?php

declare(strict_types=1);

namespace Digitalku\Core\Menu;

use Closure;
use Digitalku\Core\Support\Label;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Support\Facades\Route;

final class MenuItem
{
    private Label $label;

    private ?string $icon = null;

    private ?string $route = null;

    /** @var array<string, mixed> */
    private array $routeParameters = [];

    private ?string $url = null;

    /** @var list<string> */
    private array $permissions = [];

    private string $group = 'main';

    private ?string $parent = null;

    private int $order = 100;

    private ?Closure $badge = null;

    private ?string $activePattern = null;

    /** @var (Closure(Authorizable): bool)|null */
    private ?Closure $condition = null;

    public function __construct(public readonly string $key)
    {
        $this->label = Label::from($key);
    }

    /** @param string|array<string, string> $label */
    public function label(string|array $label): self
    {
        $this->label = Label::from($label);

        return $this;
    }

    public function icon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    /** @param array<string, mixed> $parameters */
    public function route(string $name, array $parameters = []): self
    {
        $this->route = $name;
        $this->routeParameters = $parameters;

        return $this;
    }

    public function url(string $url): self
    {
        $this->url = $url;

        return $this;
    }

    /**
     * Visible when the user has ANY of the given permissions.
     *
     * @param  string|list<string>  $permissions
     */
    public function can(string|array $permissions): self
    {
        $this->permissions = (array) $permissions;

        return $this;
    }

    public function group(string $group): self
    {
        $this->group = $group;

        return $this;
    }

    public function parent(string $key): self
    {
        $this->parent = $key;

        return $this;
    }

    public function order(int $order): self
    {
        $this->order = $order;

        return $this;
    }

    /** Closure returning an int|string|null badge (e.g. pending count). */
    /**
     * Extra visibility rule on top of can(), e.g. "the user is linked to a
     * student record". Also applies to the Super Admin, who passes every can().
     *
     * @param  Closure(Authorizable): bool  $condition
     */
    public function when(Closure $condition): self
    {
        $this->condition = $condition;

        return $this;
    }

    public function badge(Closure $badge): self
    {
        $this->badge = $badge;

        return $this;
    }

    /** Route-name pattern that marks the item active, e.g. "dk.admin.users.*". */
    public function activeWhen(string $pattern): self
    {
        $this->activePattern = $pattern;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label->resolve();
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getGroup(): string
    {
        return $this->group;
    }

    public function getParent(): ?string
    {
        return $this->parent;
    }

    public function getOrder(): int
    {
        return $this->order;
    }

    public function hasLink(): bool
    {
        return $this->route !== null || $this->url !== null;
    }

    public function getUrl(): ?string
    {
        if ($this->url !== null) {
            return $this->url;
        }

        if ($this->route !== null && Route::has($this->route)) {
            return route($this->route, $this->routeParameters);
        }

        return null;
    }

    public function getBadge(): int|string|null
    {
        if ($this->badge === null) {
            return null;
        }

        $value = ($this->badge)();

        return is_int($value) || is_string($value) ? $value : null;
    }

    public function isActive(): bool
    {
        $pattern = $this->activePattern ?? ($this->route !== null ? $this->route.'*' : null);

        return $pattern !== null && request()->routeIs($pattern);
    }

    public function isVisibleTo(?Authorizable $user): bool
    {
        if ($this->condition !== null && ($user === null || ! ($this->condition)($user))) {
            return false;
        }

        if ($this->permissions === []) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        foreach ($this->permissions as $permission) {
            if ($user->can($permission)) {
                return true;
            }
        }

        return false;
    }
}

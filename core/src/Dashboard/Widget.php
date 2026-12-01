<?php

declare(strict_types=1);

namespace Digitalku\Core\Dashboard;

use Closure;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Dashboard widget: a Blade view or a Livewire component, `width` columns of a
 * 4-column grid (1–4; phones always use the full width).
 */
class Widget
{
    private ?string $view = null;

    private ?string $livewire = null;

    /** @var array<string, mixed> */
    private array $data = [];

    private int $width = 1;

    private int $order = 100;

    /** @var string|list<string>|Closure(?Authorizable): bool|null */
    private string|array|Closure|null $can = null;

    final public function __construct(public readonly string $key) {}

    public static function make(string $key): static
    {
        return new static($key);
    }

    /** @param  array<string, mixed>  $data */
    public function view(string $view, array $data = []): static
    {
        $this->view = $view;
        $this->data = $data;

        return $this;
    }

    /** @param  array<string, mixed>  $parameters */
    public function livewire(string $component, array $parameters = []): static
    {
        $this->livewire = $component;
        $this->data = $parameters;

        return $this;
    }

    public function width(int $columns): static
    {
        $this->width = max(1, min(4, $columns));

        return $this;
    }

    public function order(int $order): static
    {
        $this->order = $order;

        return $this;
    }

    /** @param  string|list<string>|Closure(?Authorizable): bool  $ability  permission(s) (any) or callback */
    public function can(string|array|Closure $ability): static
    {
        $this->can = $ability;

        return $this;
    }

    public function getView(): ?string
    {
        return $this->view;
    }

    public function getLivewire(): ?string
    {
        return $this->livewire;
    }

    /** @return array<string, mixed> */
    public function getData(): array
    {
        return $this->data;
    }

    public function getWidth(): int
    {
        return $this->width;
    }

    public function getOrder(): int
    {
        return $this->order;
    }

    public function isVisibleTo(?Authorizable $user): bool
    {
        if ($this->can === null) {
            return true;
        }

        if ($this->can instanceof Closure) {
            return (bool) ($this->can)($user);
        }

        if ($user === null) {
            return false;
        }

        foreach ((array) $this->can as $ability) {
            if ($user->can($ability)) {
                return true;
            }
        }

        return false;
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Table;

use Closure;
use Digitalku\Core\Support\Label;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Row action: a link (url), a server handler (handle, optionally confirmed),
 * or opening a drawer with the record id.
 */
class Action
{
    /** @var string|array<string, string>|null */
    protected string|array|null $label = null;

    protected ?string $icon = null;

    protected ?Closure $url = null;

    protected ?Closure $handler = null;

    protected ?string $drawer = null;

    protected ?string $confirm = null;

    protected bool $danger = false;

    protected string|Closure|null $can = null;

    protected ?Closure $visible = null;

    final public function __construct(public readonly string $name) {}

    public static function make(string $name): static
    {
        return new static($name);
    }

    /** Shortcut for an action that opens a drawer (e.g. a form). */
    public static function drawer(string $name, string $drawer): static
    {
        return (new static($name))->opensDrawer($drawer);
    }

    /** @param  string|array<string, string>  $label */
    public function label(string|array $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    /** @param  Closure(Model $record): string  $url */
    public function url(Closure $url): static
    {
        $this->url = $url;

        return $this;
    }

    /** @param  Closure  $handler  receives the record (row action) or a collection (bulk action) */
    public function handle(Closure $handler): static
    {
        $this->handler = $handler;

        return $this;
    }

    public function opensDrawer(string $drawer): static
    {
        $this->drawer = $drawer;

        return $this;
    }

    public function confirm(?string $message = null): static
    {
        $this->confirm = $message ?? __('dk::ui.confirm_message');

        return $this;
    }

    public function danger(bool $danger = true): static
    {
        $this->danger = $danger;

        return $this;
    }

    /** Permission name or Closure(Model|null $record): bool */
    public function can(string|Closure $ability): static
    {
        $this->can = $ability;

        return $this;
    }

    /** @param  Closure(Model $record): bool  $visible */
    public function visible(Closure $visible): static
    {
        $this->visible = $visible;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label !== null ? Label::from($this->label)->resolve() : Str::headline($this->name);
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getConfirm(): ?string
    {
        return $this->confirm;
    }

    public function isDanger(): bool
    {
        return $this->danger;
    }

    public function getDrawer(): ?string
    {
        return $this->drawer;
    }

    public function urlFor(Model $record): ?string
    {
        return $this->url !== null ? ($this->url)($record) : null;
    }

    public function hasHandler(): bool
    {
        return $this->handler !== null;
    }

    public function run(mixed $target): mixed
    {
        return $this->handler !== null ? ($this->handler)($target) : null;
    }

    public function allowed(?Model $record = null): bool
    {
        if ($record !== null && $this->visible !== null && ! ($this->visible)($record)) {
            return false;
        }

        return match (true) {
            $this->can === null => true,
            $this->can instanceof Closure => (bool) ($this->can)($record),
            default => Gate::allows($this->can, $record === null ? [] : [$record]),
        };
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Table;

use Closure;
use Digitalku\Core\Support\Label;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Table filter. Quick filters sit above the table, advanced ones in a drawer.
 * Default query: where(name, value); relation names ("roles.id") use whereHas.
 */
class Filter
{
    /** @var string|array<array-key, string>|null */
    private string|array|null $label = null;

    /** @var array<array-key, string>|Closure(): array<array-key, string> */
    private array|Closure $options = [];

    private ?Closure $query = null;

    private bool $advanced = false;

    final public function __construct(
        public readonly string $name,
        public readonly string $type,
    ) {}

    public static function select(string $name): static
    {
        return new static($name, 'select');
    }

    /** Yes / no filter on a boolean column. */
    public static function toggle(string $name): static
    {
        return new static($name, 'toggle');
    }

    public static function text(string $name): static
    {
        return new static($name, 'text');
    }

    /**
     * Date picker. Default: same day. Date ranges are two filters with their own
     * query, e.g. Filter::date('from')->query(fn ($q, $v) => $q->whereDate('created_at', '>=', $v)).
     */
    public static function date(string $name): static
    {
        return new static($name, 'date');
    }

    /** @param  string|array<array-key, string>  $label */
    public function label(string|array $label): static
    {
        $this->label = $label;

        return $this;
    }

    /** @param  array<array-key, string>|Closure(): array<array-key, string>  $options */
    public function options(array|Closure $options): static
    {
        $this->options = $options;

        return $this;
    }

    /** @param  Closure(Builder<covariant Model> $query, string $value): mixed  $query */
    public function query(Closure $query): static
    {
        $this->query = $query;

        return $this;
    }

    public function advanced(bool $advanced = true): static
    {
        $this->advanced = $advanced;

        return $this;
    }

    /** Key in DataTable::$filters and the URL (dots would nest in Livewire). */
    public function key(): string
    {
        return str_replace('.', '__', $this->name);
    }

    public function isAdvanced(): bool
    {
        return $this->advanced;
    }

    public function getLabel(): string
    {
        return $this->label !== null
            ? Label::from($this->label)->resolve()
            : Str::of($this->name)->before('.')->replace('_', ' ')->ucfirst()->toString();
    }

    /** @return array<array-key, string> */
    public function getOptions(): array
    {
        if ($this->type === 'toggle') {
            return ['1' => self::translate('dk::ui.yes'), '0' => self::translate('dk::ui.no')];
        }

        return $this->options instanceof Closure ? ($this->options)() : $this->options;
    }

    /** Human label of the active value (for chips). */
    public function valueLabel(string $value): string
    {
        return match ($this->type) {
            'text' => $value,
            'date' => strtotime($value) !== false ? date((string) preference('general.regional.date_format', null, 'd/m/Y'), (int) strtotime($value)) : $value,
            default => $this->getOptions()[$value] ?? $value,
        };
    }

    /** @param  Builder<covariant Model>  $query */
    public function apply(Builder $query, string $value): void
    {
        if ($this->query !== null) {
            ($this->query)($query, $value);

            return;
        }

        $apply = function (Builder $q, string $column) use ($value): void {
            match ($this->type) {
                'toggle' => $q->where($column, $value === '1'),
                'text' => $q->whereLike($column, '%'.$value.'%'),
                'date' => $q->whereDate($column, $value),
                default => $q->where($column, $value),
            };
        };

        if (str_contains($this->name, '.')) {
            $query->whereHas(Str::beforeLast($this->name, '.'), fn (Builder $q) => $apply($q, Str::afterLast($this->name, '.')));

            return;
        }

        $apply($query, $this->name);
    }

    private static function translate(string $key): string
    {
        $text = __($key);

        return is_string($text) ? $text : $key;
    }
}

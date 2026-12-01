<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Table;

use Closure;
use DateTimeInterface;
use Digitalku\Core\Support\Label;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Table column. Dot names read relations ("roles.name" lists every role name).
 */
class Column
{
    /** @var string|array<string, string>|null */
    private string|array|null $label = null;

    private bool $searchable = false;

    private bool $sortable = false;

    private int $priority = 1;

    private bool $hiddenByDefault = false;

    private bool $toggleable = true;

    private string $type = 'text';

    /** @var array<string, string> value → badge variant */
    private array $badgeColors = [];

    private ?string $dateFormat = null;

    private ?Closure $formatter = null;

    private ?Closure $html = null;

    private string $align = 'start';

    final public function __construct(public readonly string $name) {}

    public static function make(string $name): static
    {
        return new static($name);
    }

    /** @param  string|array<string, string>  $label  text or locale map */
    public function label(string|array $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function searchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;

        return $this;
    }

    public function sortable(bool $sortable = true): static
    {
        $this->sortable = $sortable;

        return $this;
    }

    /** 1 = always visible, 2 = hidden below 1024px, 3 = hidden below 1280px. */
    public function priority(int $priority): static
    {
        $this->priority = max(1, min(3, $priority));

        return $this;
    }

    public function hidden(bool $hidden = true): static
    {
        $this->hiddenByDefault = $hidden;

        return $this;
    }

    public function notToggleable(): static
    {
        $this->toggleable = false;

        return $this;
    }

    /** @param  array<string, string>  $colors  value → variant (primary, success, warning, danger, info, gray) */
    public function badge(array $colors = []): static
    {
        $this->type = 'badge';
        $this->badgeColors = $colors;

        return $this;
    }

    public function boolean(): static
    {
        $this->type = 'boolean';
        $this->align = 'center';

        return $this;
    }

    public function date(?string $format = null): static
    {
        $this->type = 'date';
        $this->dateFormat = $format;

        return $this;
    }

    public function dateTime(?string $format = null): static
    {
        $this->type = 'datetime';
        $this->dateFormat = $format;

        return $this;
    }

    /**
     * Output matches the column type: scalar for text (escaped), bool for boolean, list<string> for badge.
     *
     * @param  Closure(mixed $value, Model $record): (string|int|float|bool|list<string>|null)  $formatter
     */
    public function format(Closure $formatter): static
    {
        $this->formatter = $formatter;

        return $this;
    }

    /** @param  Closure(Model $record): (string|HtmlString)  $html  output is NOT escaped: sanitize yourself */
    public function html(Closure $html): static
    {
        $this->type = 'html';
        $this->html = $html;

        return $this;
    }

    public function alignEnd(): static
    {
        $this->align = 'end';

        return $this;
    }

    public function getLabel(): string
    {
        if ($this->label !== null) {
            return Label::from($this->label)->resolve();
        }

        return Str::of($this->name)->afterLast('.')->replace('_', ' ')->ucfirst()->toString();
    }

    public function isSearchable(): bool
    {
        return $this->searchable;
    }

    public function isSortable(): bool
    {
        return $this->sortable && ! $this->isRelation();
    }

    public function isHiddenByDefault(): bool
    {
        return $this->hiddenByDefault;
    }

    public function isToggleable(): bool
    {
        return $this->toggleable;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getAlign(): string
    {
        return $this->align;
    }

    public function isRelation(): bool
    {
        return str_contains($this->name, '.');
    }

    public function relationName(): string
    {
        return Str::beforeLast($this->name, '.');
    }

    public function attributeName(): string
    {
        return Str::afterLast($this->name, '.');
    }

    /** Raw value; to-many relations give a list. */
    public function value(Model $record): mixed
    {
        if (! $this->isRelation()) {
            return $record->getAttribute($this->name);
        }

        $related = data_get($record, $this->relationName());

        if ($related instanceof Collection) {
            return $related->pluck($this->attributeName())->filter(fn ($v) => $v !== null)->values()->all();
        }

        return data_get($related, $this->attributeName());
    }

    /** Escaped text for "text" columns, list of strings for badges, HtmlString for html. */
    public function display(Model $record): mixed
    {
        if ($this->html !== null) {
            $out = ($this->html)($record);

            return $out instanceof HtmlString ? $out : new HtmlString($out);
        }

        $value = $this->value($record);

        if ($this->formatter !== null) {
            return ($this->formatter)($value, $record);
        }

        return match ($this->type) {
            'date', 'datetime' => $this->formatDate($value),
            'boolean' => (bool) $value,
            'badge' => array_map(fn ($v) => (string) $v, is_array($value) ? $value : ($value === null ? [] : [$value])),
            default => is_array($value) ? implode(', ', $value) : $value,
        };
    }

    public function badgeVariant(string $value): string
    {
        return $this->badgeColors[$value] ?? 'gray';
    }

    private function formatDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $date = $value instanceof DateTimeInterface ? Carbon::instance($value) : Carbon::parse((string) $value);
        $date = $date->setTimezone((string) preference('general.regional.timezone', null, config('app.timezone')));
        $format = $this->dateFormat ?? (string) preference('general.regional.date_format', null, 'd/m/Y');

        return $date->translatedFormat($this->type === 'datetime' && $this->dateFormat === null ? $format.' H:i' : $format);
    }
}

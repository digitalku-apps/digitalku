<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Form;

use Closure;
use Digitalku\Core\Support\HtmlSanitizer;
use Digitalku\Core\Support\Label;
use Digitalku\Core\UI\MediaPicker;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Form field. Values live in the form's `$data[name]`; translatable fields
 * hold one value per active locale (`$data[name][locale]`).
 */
class Field implements Node
{
    public const TYPES = [
        'text', 'email', 'password', 'number', 'url', 'tel', 'textarea', 'select', 'multiselect',
        'checkbox', 'toggle', 'radio', 'date', 'datetime', 'time', 'color', 'code', 'file', 'image', 'editor',
    ];

    /** @var string|array<string, string>|null */
    private string|array|null $label = null;

    /** @var string|array<string, string>|null */
    private string|array|null $help = null;

    private ?string $placeholder = null;

    private bool $required = false;

    private bool $requiredOnCreate = false;

    /** @var list<mixed> */
    private array $rules = [];

    private mixed $default = null;

    /** @var array<array-key, string>|Closure(): array<array-key, string> */
    private array|Closure $options = [];

    private bool $searchable = false;

    private int|string $span = 1;

    private bool $disabled = false;

    private bool $mediaPicker = true;

    private bool $translatable = false;

    /** @var array{0: string, 1: mixed}|null */
    private ?array $visibleWhen = null;

    private ?string $uniqueTable = null;

    private ?string $uniqueColumn = null;

    /** @var list<string> */
    private array $accept = [];

    private int $maxKb = 2048;

    private string $disk = 'public';

    private string $directory = 'uploads';

    private int $rows = 4;

    private string $language = 'css';

    private ?string $component = null;

    final public function __construct(
        public readonly string $name,
        public readonly string $type,
    ) {}

    public static function text(string $name): static
    {
        return new static($name, 'text');
    }

    public static function email(string $name): static
    {
        return new static($name, 'email');
    }

    public static function password(string $name): static
    {
        return new static($name, 'password');
    }

    public static function number(string $name): static
    {
        return new static($name, 'number');
    }

    public static function url(string $name): static
    {
        return new static($name, 'url');
    }

    public static function tel(string $name): static
    {
        return new static($name, 'tel');
    }

    public static function textarea(string $name): static
    {
        return new static($name, 'textarea');
    }

    public static function select(string $name): static
    {
        return new static($name, 'select');
    }

    public static function multiselect(string $name): static
    {
        return new static($name, 'multiselect');
    }

    public static function checkbox(string $name): static
    {
        return new static($name, 'checkbox');
    }

    public static function toggle(string $name): static
    {
        return new static($name, 'toggle');
    }

    public static function radio(string $name): static
    {
        return new static($name, 'radio');
    }

    public static function date(string $name): static
    {
        return new static($name, 'date');
    }

    public static function datetime(string $name): static
    {
        return new static($name, 'datetime');
    }

    public static function time(string $name): static
    {
        return new static($name, 'time');
    }

    public static function color(string $name): static
    {
        return new static($name, 'color');
    }

    public static function code(string $name): static
    {
        return new static($name, 'code');
    }

    public static function file(string $name): static
    {
        return new static($name, 'file');
    }

    public static function editor(string $name): static
    {
        return new static($name, 'editor');
    }

    public static function image(string $name): static
    {
        return (new static($name, 'image'))->accept(['jpg', 'jpeg', 'png', 'webp', 'gif']);
    }

    // ── configuration ────────────────────────────────────────────────────

    /** @param  string|array<string, string>  $label */
    public function label(string|array $label): static
    {
        $this->label = $label;

        return $this;
    }

    /** @param  string|array<string, string>  $help */
    public function help(string|array $help): static
    {
        $this->help = $help;

        return $this;
    }

    public function placeholder(string $placeholder): static
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function required(bool $required = true): static
    {
        $this->required = $required;

        return $this;
    }

    /** Required when creating; when editing an empty value keeps the current one (passwords). */
    public function requiredOnCreate(): static
    {
        $this->requiredOnCreate = true;

        return $this;
    }

    /** @param  string|list<mixed>  $rules */
    public function rules(string|array $rules): static
    {
        $this->rules = [...$this->rules, ...(is_string($rules) ? explode('|', $rules) : $rules)];

        return $this;
    }

    public function default(mixed $value): static
    {
        $this->default = $value;

        return $this;
    }

    /** @param  array<array-key, string>|Closure(): array<array-key, string>  $options */
    public function options(array|Closure $options): static
    {
        $this->options = $options;

        return $this;
    }

    /** Select with a search box. */
    public function searchable(bool $searchable = true): static
    {
        $this->searchable = $searchable;

        return $this;
    }

    /** Grid columns to span (int) or 'full'. */
    public function columnSpan(int|string $span): static
    {
        $this->span = $span;

        return $this;
    }

    public function disabled(bool $disabled = true): static
    {
        $this->disabled = $disabled;

        return $this;
    }

    /** One value per active language, shown as language tabs. */
    public function translatable(bool $translatable = true): static
    {
        $this->translatable = $translatable;

        return $this;
    }

    /** Show (and validate) only when another field has the given value (or contains it, for multiselects). */
    public function visibleWhen(string $field, mixed $value): static
    {
        $this->visibleWhen = [$field, $value];

        return $this;
    }

    /** Unique in a table (or model class); the record being edited is ignored. */
    public function unique(string $table, ?string $column = null): static
    {
        $this->uniqueTable = $table;
        $this->uniqueColumn = $column;

        return $this;
    }

    /** @param  list<string>  $extensions */
    public function accept(array $extensions): static
    {
        $this->accept = $extensions;

        return $this;
    }

    /** Offer "choose from media" on image/file fields (when a picker module is installed). */
    public function mediaPicker(bool $enabled = true): static
    {
        $this->mediaPicker = $enabled;

        return $this;
    }

    public function allowsMediaPicker(): bool
    {
        return $this->mediaPicker && $this->isUpload();
    }

    public function maxSize(int $kilobytes): static
    {
        $this->maxKb = $kilobytes;

        return $this;
    }

    public function disk(string $disk, string $directory = 'uploads'): static
    {
        $this->disk = $disk;
        $this->directory = $directory;

        return $this;
    }

    public function rows(int $rows): static
    {
        $this->rows = $rows;

        return $this;
    }

    /** Code editor language hint (css, js, html, json). */
    public function language(string $language): static
    {
        $this->language = $language;

        return $this;
    }

    /** Render with a custom Blade view instead of the built-in input. */
    public function component(string $view): static
    {
        $this->component = $view;

        return $this;
    }

    // ── reading ──────────────────────────────────────────────────────────

    public function fields(): array
    {
        return [$this];
    }

    public function getLabel(): string
    {
        return $this->label !== null ? Label::from($this->label)->resolve() : Str::headline($this->name);
    }

    public function getHelp(): ?string
    {
        return $this->help !== null ? Label::from($this->help)->resolve() : null;
    }

    public function getPlaceholder(): ?string
    {
        return $this->placeholder;
    }

    public function isRequired(bool $creating = true): bool
    {
        return $this->required || ($this->requiredOnCreate && $creating);
    }

    /** Empty value on edit means "keep the current value". */
    public function keepsEmptyOnEdit(): bool
    {
        return $this->requiredOnCreate || $this->type === 'password';
    }

    /** @return array<array-key, string> */
    public function getOptions(): array
    {
        return $this->options instanceof Closure ? ($this->options)() : $this->options;
    }

    public function isSearchable(): bool
    {
        return $this->searchable;
    }

    public function getSpan(): int|string
    {
        return $this->span;
    }

    public function isDisabled(): bool
    {
        return $this->disabled;
    }

    public function isTranslatable(): bool
    {
        return $this->translatable;
    }

    /** @return array{0: string, 1: mixed}|null */
    public function getVisibleWhen(): ?array
    {
        return $this->visibleWhen;
    }

    /** @param  array<string, mixed>  $data */
    public function isVisible(array $data): bool
    {
        if ($this->visibleWhen === null) {
            return true;
        }

        [$field, $value] = $this->visibleWhen;
        $current = $data[$field] ?? null;

        if (is_array($value)) {
            // Visible when the other field has any of these values.
            return in_array((string) $current, array_map('strval', $value), true);
        }
        if (is_array($current)) {
            return in_array((string) $value, array_map('strval', $current), true);
        }

        return is_bool($value) ? (bool) $current === $value : (string) $current === (string) $value;
    }

    public function isUpload(): bool
    {
        return $this->type === 'file' || $this->type === 'image';
    }

    /** @return list<string> */
    public function getAccept(): array
    {
        return $this->accept;
    }

    public function getDisk(): string
    {
        return $this->disk;
    }

    public function getDirectory(): string
    {
        return $this->directory;
    }

    public function getRows(): int
    {
        return $this->rows;
    }

    public function getLanguage(): string
    {
        return $this->language;
    }

    public function getComponent(): ?string
    {
        return $this->component;
    }

    public function getDefault(): mixed
    {
        if ($this->default !== null) {
            return $this->default;
        }

        return match ($this->type) {
            'multiselect' => [],
            'checkbox', 'toggle' => false,
            default => $this->translatable ? [] : null,
        };
    }

    /**
     * Validation rules keyed by Livewire property path.
     *
     * @param  list<string>  $locales  active locales, first = default
     * @return array<string, list<mixed>>
     */
    public function validationRules(bool $creating, string|int|null $recordId, array $locales): array
    {
        $base = $this->typeRules();

        if ($this->uniqueTable !== null) {
            $unique = Rule::unique($this->uniqueTable, $this->uniqueColumn ?? $this->name);
            $base[] = $recordId !== null ? $unique->ignore($recordId) : $unique;
        }

        $required = $this->isRequired($creating) ? 'required' : 'nullable';

        if ($this->isUpload()) {
            $key = 'uploads.'.$this->name;
            $accept = $this->accept;
            $picked = ['string', 'max:2048', function (string $attribute, mixed $value, Closure $fail) use ($accept) {
                if (! MediaPicker::isUrl($value) || ! MediaPicker::urlHasExtension((string) $value, $accept)) {
                    $fail(__('validation.extensions', ['attribute' => $this->getLabel(), 'values' => implode(', ', $accept)]));
                }
            }];

            return [$key => ['nullable', Rule::when(fn ($input) => is_string(data_get($input, $key)), $picked, $base)]];
        }

        if ($this->translatable) {
            $rules = ['data.'.$this->name => ['array']];
            foreach ($locales as $i => $locale) {
                $rules['data.'.$this->name.'.'.$locale] = [$i === 0 ? $required : 'nullable', ...$base];
            }

            return $rules;
        }

        if ($this->type === 'multiselect') {
            $rules = ['data.'.$this->name => [$required, 'array']];
            if (($options = $this->getOptions()) !== [] && ! $this->options instanceof Closure) {
                $rules['data.'.$this->name.'.*'] = [Rule::in(array_map('strval', array_keys($options)))];
            }

            return $rules;
        }

        return ['data.'.$this->name => [$required, ...$base]];
    }

    /** @return list<mixed> */
    private function typeRules(): array
    {
        $rules = match ($this->type) {
            'email' => ['email', 'max:255'],
            'url' => ['url', 'max:2048'],
            'number' => ['numeric'],
            'text', 'tel', 'password' => ['string', 'max:255'],
            'textarea', 'code', 'editor' => ['string', 'max:65535'],
            'checkbox', 'toggle' => ['boolean'],
            'date' => ['date'],
            'datetime' => ['date'],
            'time' => ['date_format:H:i'],
            'color' => ['regex:/^#[0-9a-fA-F]{6}$/'],
            'select', 'radio' => $this->options instanceof Closure || $this->options === []
                ? [] : [Rule::in(array_map('strval', array_keys($this->options)))],
            'file' => ['file', 'max:'.$this->maxKb, ...($this->accept ? ['extensions:'.implode(',', $this->accept)] : [])],
            'image' => ['image', 'max:'.$this->maxKb, 'extensions:'.implode(',', $this->accept)],
            default => [],
        };

        return [...$rules, ...$this->rules];
    }

    /** Value from the model/array → form state. */
    public function hydrate(mixed $value): mixed
    {
        if ($this->type === 'datetime' && $value !== null && $value !== '') {
            return Carbon::parse($value)->setTimezone(self::userTimezone())->format('Y-m-d\TH:i');
        }

        if ($this->type === 'date' && $value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if ($this->type === 'password') {
            return null;
        }

        return $value ?? $this->getDefault();
    }

    /** Form state → value passed to save(). */
    public function dehydrate(mixed $value): mixed
    {
        if ($this->type === 'datetime' && $value !== null && $value !== '') {
            return Carbon::parse((string) $value, self::userTimezone())->setTimezone((string) config('app.timezone', 'UTC'));
        }

        if ($this->type === 'checkbox' || $this->type === 'toggle') {
            return (bool) $value;
        }

        if ($this->type === 'editor') {
            $html = HtmlSanitizer::clean(is_string($value) ? $value : null);

            return $html === '' ? null : $html;
        }

        return $value === '' ? null : $value;
    }

    private static function userTimezone(): string
    {
        return (string) preference('general.regional.timezone', null, config('app.timezone', 'UTC'));
    }
}

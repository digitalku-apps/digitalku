<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings;

use Closure;
use Digitalku\Core\Support\Label;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * One setting field. Full key: {category}.{card}.{field}
 */
final class Field
{
    public const array TYPES = [
        'text', 'textarea', 'number', 'email', 'url', 'toggle', 'select', 'multiselect', 'radio',
        'color', 'image', 'file', 'secret', 'json', 'key-value', 'repeater', 'timezone', 'locale',
        'currency', 'code', 'custom',
    ];

    private ?Label $label = null;

    private ?Label $help = null;

    private mixed $default = null;

    /** @var list<string|ValidationRule>|string */
    private array|string $rules = [];

    /** @var array<int|string, string>|Closure|null */
    private array|Closure|null $options = null;

    /** @var array{field: string, value: mixed}|null */
    private ?array $visibleWhen = null;

    private bool $readonly = false;

    private bool $userOverridable = false;

    private ?string $component = null;

    private ?string $language = null;

    private bool $translatable = false;

    public string $key = '';

    public function __construct(
        public readonly string $name,
        public readonly string $type,
    ) {
        if (! in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException("Unknown setting field type [{$type}].");
        }
    }

    /** @param string|array<string, string> $label */
    public function label(string|array $label): self
    {
        $this->label = Label::from($label);

        return $this;
    }

    /** @param string|array<string, string> $help */
    public function help(string|array $help): self
    {
        $this->help = Label::from($help);

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    /** @param list<string|ValidationRule>|string $rules  rule strings or rule objects */
    public function rules(array|string $rules): self
    {
        $this->rules = $rules;

        return $this;
    }

    /** @param array<int|string, string>|Closure $options */
    public function options(array|Closure $options): self
    {
        $this->options = $options;

        return $this;
    }

    /** Show this field only when another field of the same card has the given value. */
    public function visibleWhen(string $field, mixed $value): self
    {
        $this->visibleWhen = ['field' => $field, 'value' => $value];

        return $this;
    }

    public function readonly(bool $readonly = true): self
    {
        $this->readonly = $readonly;

        return $this;
    }

    /** Allow each user to override the global value in their preferences. */
    public function userOverridable(bool $overridable = true): self
    {
        $this->userOverridable = $overridable;

        return $this;
    }

    /** One value per active language (text/textarea); stored as {locale: value}. */
    public function translatable(bool $translatable = true): self
    {
        $this->translatable = $translatable;

        return $this;
    }

    public function isTranslatable(): bool
    {
        return $this->translatable;
    }

    /** Syntax of "code" fields: json (default), css, html, javascript. */
    public function language(string $language): self
    {
        $this->language = $language;

        return $this;
    }

    public function getLanguage(): string
    {
        return $this->language ?? 'json';
    }

    /** Livewire component for "custom" fields. */
    public function component(string $component): self
    {
        $this->component = $component;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label?->resolve() ?? $this->name;
    }

    public function getHelp(): ?string
    {
        return $this->help?->resolve();
    }

    public function labelObject(): ?Label
    {
        return $this->label;
    }

    public function helpObject(): ?Label
    {
        return $this->help;
    }

    public function getDefault(): mixed
    {
        return $this->default;
    }

    /** @return list<string|ValidationRule> */
    public function getRules(): array
    {
        $rules = is_string($this->rules) ? explode('|', $this->rules) : $this->rules;

        return array_values(array_filter($rules, fn ($rule) => $rule !== ''));
    }

    /** @return array<int|string, string> */
    public function getOptions(): array
    {
        $options = $this->options instanceof Closure ? ($this->options)() : $this->options;

        return is_array($options) ? $options : [];
    }

    /** @return array{field: string, value: mixed}|null */
    public function getVisibleWhen(): ?array
    {
        return $this->visibleWhen;
    }

    public function isReadonly(): bool
    {
        return $this->readonly;
    }

    public function isUserOverridable(): bool
    {
        return $this->userOverridable;
    }

    public function isSecret(): bool
    {
        return $this->type === 'secret';
    }

    public function getComponent(): ?string
    {
        return $this->component;
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\Support;

/**
 * A translatable label: either a translation key ("dk::menu.users")
 * or an inline map of locale => text (["id" => "Pengguna", "en" => "Users"]).
 */
final readonly class Label
{
    /**
     * @param  string|array<string, string>  $value
     */
    public function __construct(public string|array $value) {}

    /**
     * @param  string|array<string, string>|self  $value
     */
    public static function from(string|array|self $value): self
    {
        return $value instanceof self ? $value : new self($value);
    }

    public function resolve(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if (is_array($this->value)) {
            $fallback = (string) config('app.fallback_locale', 'en');

            return $this->value[$locale] ?? $this->value[$fallback] ?? array_values($this->value)[0] ?? '';
        }

        $translated = __($this->value, [], $locale);

        return is_string($translated) ? $translated : $this->value;
    }

    public function __toString(): string
    {
        return $this->resolve();
    }
}

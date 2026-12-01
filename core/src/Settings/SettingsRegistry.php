<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings;

use Digitalku\Core\Support\Label;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Support\Str;

/**
 * Category → Card → Field definitions, contributed by core, modules and the app.
 */
class SettingsRegistry
{
    /** @var array<string, Category> */
    private array $categories = [];

    /**
     * @param  string|array<string, string>  $label
     */
    public function category(string $key, string|array $label): Category
    {
        return $this->categories[$key] ??= new Category($key, Label::from($label));
    }

    /**
     * Categories sorted by order (optionally only those the user may access).
     *
     * @return array<string, Category>
     */
    public function categories(?Authorizable $user = null, bool $filter = false): array
    {
        $categories = $this->categories;

        if ($filter) {
            $categories = array_filter($categories, fn (Category $c) => $this->canAccess($c, $user));
        }

        uasort($categories, fn (Category $a, Category $b) => [$a->getOrder(), $a->key] <=> [$b->getOrder(), $b->key]);

        return $categories;
    }

    public function getCategory(string $key): ?Category
    {
        return $this->categories[$key] ?? null;
    }

    public function canAccess(Category $category, ?Authorizable $user): bool
    {
        $permission = $category->getPermission();

        return $permission === null || ($user !== null && $user->can($permission));
    }

    public function canAccessCard(Category $category, Card $card, ?Authorizable $user): bool
    {
        $permission = $card->getPermission();

        return $this->canAccess($category, $user) && ($permission === null || ($user !== null && $user->can($permission)));
    }

    /**
     * Cards of a category the user may open.
     *
     * @return array<string, Card>
     */
    public function cardsFor(Category $category, ?Authorizable $user): array
    {
        return array_filter($category->cards(), fn (Card $card) => $this->canAccessCard($category, $card, $user));
    }

    public function field(string $key): ?Field
    {
        [$category, $card, $name] = array_pad(explode('.', $key, 3), 3, null);

        if ($category === null || $card === null || $name === null) {
            return null;
        }

        return ($this->categories[$category] ?? null)?->getCard($card)?->fields()[$name] ?? null;
    }

    /** @return array<string, Field> keyed by full key */
    public function fields(): array
    {
        $fields = [];

        foreach ($this->categories as $category) {
            foreach ($category->cards() as $card) {
                foreach ($card->fields() as $field) {
                    $fields[$field->key] = $field;
                }
            }
        }

        return $fields;
    }

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        return array_map(fn (Field $field) => $field->getDefault(), $this->fields());
    }

    /**
     * Search category, card and field labels, help texts and keywords in the given locales.
     *
     * @param  list<string>  $locales
     * @return list<array{category: string, card: string, field: string|null, path: string}>
     */
    public function search(string $query, array $locales, ?Authorizable $user = null): array
    {
        $query = Str::lower(trim($query));

        if ($query === '') {
            return [];
        }

        $results = [];

        foreach ($this->categories($user, filter: true) as $category) {
            foreach ($this->cardsFor($category, $user) as $card) {
                $cardTexts = [...$this->texts($category->label, $locales), ...$this->texts($card->label, $locales),
                    ...$this->texts($card->descriptionObject(), $locales), ...$card->getKeywords()];

                $cardMatched = $this->matches($query, $cardTexts);

                foreach ($card->fields() as $field) {
                    $fieldTexts = [$field->name, ...$this->texts($field->labelObject(), $locales), ...$this->texts($field->helpObject(), $locales)];

                    if ($this->matches($query, $fieldTexts)) {
                        $results[] = [
                            'category' => $category->key,
                            'card' => $card->key,
                            'field' => $field->name,
                            'path' => $category->label->resolve().' › '.$card->label->resolve().' › '.$field->getLabel(),
                        ];
                        $cardMatched = false; // field results already point to this card
                    }
                }

                if ($cardMatched) {
                    $results[] = [
                        'category' => $category->key,
                        'card' => $card->key,
                        'field' => null,
                        'path' => $category->label->resolve().' › '.$card->label->resolve(),
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * @param  list<string>  $locales
     * @return list<string>
     */
    private function texts(?Label $label, array $locales): array
    {
        if ($label === null) {
            return [];
        }

        return array_values(array_unique(array_map(fn (string $locale) => $label->resolve($locale), $locales)));
    }

    /** @param list<string> $haystacks */
    private function matches(string $query, array $haystacks): bool
    {
        foreach ($haystacks as $text) {
            if (str_contains(Str::lower($text), $query)) {
                return true;
            }
        }

        return false;
    }
}

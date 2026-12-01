<?php

declare(strict_types=1);

namespace Digitalku\Core\Theme;

use Closure;
use Digitalku\Core\Support\Label;

/**
 * Frontend menu locations (header, footer, …) used by themes through menu().
 * The app or a module (e.g. a CMS) provides the items for each location.
 *
 * Item: ['label' => string, 'url' => string, 'active' => bool, 'children' => list<item>, 'target' => ?string]
 */
class FrontMenu
{
    /** @var array<string, Label> */
    private array $locations = [];

    /** @var array<string, list<Closure(): list<array<string, mixed>>>> */
    private array $sources = [];

    /** @param string|array<string, string> $label */
    public function location(string $name, string|array $label): self
    {
        $this->locations[$name] = Label::from($label);

        return $this;
    }

    /** @param Closure(): list<array<string, mixed>> $items */
    public function items(string $location, Closure $items): self
    {
        $this->sources[$location][] = $items;

        return $this;
    }

    /** @return array<string, Label> */
    public function locations(): array
    {
        return $this->locations;
    }

    /** @return list<array{label: string, url: string, active: bool, target: string|null, children: list<array<string, mixed>>}> */
    public function get(string $location): array
    {
        $items = [];
        foreach ($this->sources[$location] ?? [] as $source) {
            array_push($items, ...$source());
        }

        return array_map($this->normalize(...), $items);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{label: string, url: string, active: bool, target: string|null, children: list<array<string, mixed>>}
     */
    private function normalize(array $item): array
    {
        $url = (string) ($item['url'] ?? '#');
        $children = array_map($this->normalize(...), array_values((array) ($item['children'] ?? [])));
        $path = parse_url($url, PHP_URL_PATH);
        $active = (bool) ($item['active'] ?? (is_string($path) && request()->is(ltrim($path, '/') ?: '/')));

        return [
            'label' => (string) ($item['label'] ?? ''),
            'url' => $url,
            'active' => $active || collect($children)->contains('active', true),
            'target' => isset($item['target']) ? (string) $item['target'] : null,
            'children' => $children,
        ];
    }
}

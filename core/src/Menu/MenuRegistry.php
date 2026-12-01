<?php

declare(strict_types=1);

namespace Digitalku\Core\Menu;

use Digitalku\Core\Support\Label;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Admin sidebar menu, filled by core, modules and the app.
 */
class MenuRegistry
{
    /** @var array<string, array{label: Label, order: int}> */
    private array $groups = [];

    /** @var array<string, MenuItem> */
    private array $items = [];

    /**
     * @param  string|array<string, string>  $label
     */
    public function group(string $key, string|array $label, int $order = 100): self
    {
        $this->groups[$key] = ['label' => Label::from($label), 'order' => $order];

        return $this;
    }

    /** Add an item, or return the existing one with that key so it can be changed. */
    public function item(string $key): MenuItem
    {
        return $this->items[$key] ??= new MenuItem($key);
    }

    public function remove(string $key): self
    {
        unset($this->items[$key]);

        return $this;
    }

    public function has(string $key): bool
    {
        return isset($this->items[$key]);
    }

    /**
     * Menu tree visible to the user, grouped and sorted.
     *
     * @return list<array{key: string, label: string, items: list<array{item: MenuItem, children: list<MenuItem>}>}>
     */
    public function tree(?Authorizable $user): array
    {
        $visible = array_filter($this->items, fn (MenuItem $item) => $item->isVisibleTo($user));

        $children = [];
        foreach ($visible as $item) {
            if ($item->getParent() !== null) {
                $children[$item->getParent()][] = $item;
            }
        }

        $groups = [];
        foreach ($visible as $item) {
            if ($item->getParent() !== null) {
                continue;
            }

            $kids = $this->sort($children[$item->key] ?? []);

            // Hide containers without a link whose children are all hidden.
            if (! $item->hasLink() && $kids === []) {
                continue;
            }

            $groups[$item->getGroup()][] = ['item' => $item, 'children' => $kids];
        }

        $tree = [];
        foreach ($groups as $key => $entries) {
            usort($entries, fn (array $a, array $b) => [$a['item']->getOrder(), $a['item']->key] <=> [$b['item']->getOrder(), $b['item']->key]);

            $tree[] = [
                'key' => $key,
                'label' => isset($this->groups[$key]) ? $this->groups[$key]['label']->resolve() : '',
                'order' => $this->groups[$key]['order'] ?? 100,
                'items' => $entries,
            ];
        }

        usort($tree, fn (array $a, array $b) => [$a['order'], $a['key']] <=> [$b['order'], $b['key']]);

        return array_map(fn (array $g) => ['key' => $g['key'], 'label' => $g['label'], 'items' => $g['items']], $tree);
    }

    /**
     * @param  list<MenuItem>  $items
     * @return list<MenuItem>
     */
    private function sort(array $items): array
    {
        usort($items, fn (MenuItem $a, MenuItem $b) => [$a->getOrder(), $a->key] <=> [$b->getOrder(), $b->key]);

        return $items;
    }
}

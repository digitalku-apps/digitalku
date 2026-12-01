<?php

declare(strict_types=1);

namespace Digitalku\Core\Dashboard;

use Illuminate\Contracts\Auth\Access\Authorizable;

/** Dashboard widgets from core, modules (ModuleServiceProvider::widgets) and the app. */
class WidgetRegistry
{
    /** @var array<string, Widget> */
    private array $widgets = [];

    public function add(Widget $widget): Widget
    {
        return $this->widgets[$widget->key] = $widget;
    }

    public function widget(string $key): Widget
    {
        return $this->add(Widget::make($key));
    }

    public function remove(string $key): self
    {
        unset($this->widgets[$key]);

        return $this;
    }

    public function get(string $key): ?Widget
    {
        return $this->widgets[$key] ?? null;
    }

    /** @return list<Widget> visible to the user, sorted */
    public function forUser(?Authorizable $user): array
    {
        $visible = array_values(array_filter($this->widgets, fn (Widget $w) => $w->isVisibleTo($user)));
        usort($visible, fn (Widget $a, Widget $b) => [$a->getOrder(), $a->key] <=> [$b->getOrder(), $b->key]);

        return $visible;
    }
}

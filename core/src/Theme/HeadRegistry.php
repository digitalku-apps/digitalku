<?php

declare(strict_types=1);

namespace Digitalku\Core\Theme;

use Closure;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Extra tags for <x-dk::theme.head /> (module-seo: Open Graph, canonical,
 * structured data; other modules: verification codes, feeds, ...).
 */
class HeadRegistry
{
    /** @var array<string, array{priority: int, render: Closure(PageMeta): (string|Htmlable|null)}> */
    private array $renderers = [];

    /** @var list<Closure(PageMeta): void> */
    private array $resolvers = [];

    /** @var (Closure(?string, string): string)|null */
    private ?Closure $titleFormatter = null;

    /** Fill defaults before the page meta is rendered. @param Closure(PageMeta): void $resolver */
    public function resolving(Closure $resolver): self
    {
        $this->resolvers[] = $resolver;

        return $this;
    }

    /** @param  (Closure(?string $title, string $site): string)|null  $formatter */
    public function formatTitleUsing(?Closure $formatter): self
    {
        $this->titleFormatter = $formatter;

        return $this;
    }

    public function prepare(PageMeta $meta): void
    {
        foreach ($this->resolvers as $resolver) {
            $resolver($meta);
        }
    }

    public function formatTitle(?string $title, string $siteName): string
    {
        if ($this->titleFormatter !== null) {
            return ($this->titleFormatter)($title, $siteName);
        }

        return $title !== null ? $title.' · '.$siteName : $siteName;
    }

    /** @param  Closure(PageMeta): (string|Htmlable|null)  $render  must return escaped HTML */
    public function add(string $key, Closure $render, int $priority = 100): self
    {
        $this->renderers[$key] = ['priority' => $priority, 'render' => $render];

        return $this;
    }

    public function remove(string $key): self
    {
        unset($this->renderers[$key]);

        return $this;
    }

    public function render(PageMeta $meta): string
    {
        $renderers = $this->renderers;
        uasort($renderers, fn (array $a, array $b) => $a['priority'] <=> $b['priority']);

        $out = '';
        foreach ($renderers as $entry) {
            $html = ($entry['render'])($meta);
            $out .= $html instanceof Htmlable ? $html->toHtml() : (string) $html;
        }

        return $out;
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Form;

/** Responsive grid: one column on phones, `$columns` from 640px up. */
class Grid extends Layout
{
    /** 1–4 */
    public int $columns = 1;

    /** @param  list<Node>  $children */
    public static function make(int $columns, array $children): static
    {
        $grid = new static($children);
        $grid->columns = max(1, min(4, $columns));

        return $grid;
    }

    public function view(): string
    {
        return 'grid';
    }
}

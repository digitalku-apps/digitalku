<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Form;

class Tabs extends Layout
{
    /** @param  list<Tab>  $tabs */
    public static function make(array $tabs): static
    {
        return new static($tabs);
    }

    /** @return list<Tab> */
    public function tabs(): array
    {
        return array_values(array_filter($this->children, fn (Node $n) => $n instanceof Tab));
    }

    public function view(): string
    {
        return 'tabs';
    }
}

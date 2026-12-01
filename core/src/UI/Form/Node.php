<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Form;

/** Anything that can appear in a form schema: a field or a layout (grid, section, tabs). */
interface Node
{
    /** @return list<Field> every field inside this node (itself for a field) */
    public function fields(): array;
}

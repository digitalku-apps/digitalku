<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Form;

class Section extends Layout
{
    /**
     * @param  string|array<string, string>  $title
     * @param  list<Node>  $children
     */
    public static function make(string|array $title, array $children): static
    {
        $section = new static($children);
        $section->title = $title;

        return $section;
    }

    public function view(): string
    {
        return 'section';
    }
}

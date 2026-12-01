<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Form;

use Digitalku\Core\Support\Label;

/** Base for layout nodes holding children. */
abstract class Layout implements Node
{
    /** @var string|array<string, string>|null */
    protected string|array|null $title = null;

    /** @var string|array<string, string>|null */
    protected string|array|null $description = null;

    /** @param  list<Node>  $children */
    final public function __construct(public readonly array $children) {}

    public function fields(): array
    {
        $fields = [];
        foreach ($this->children as $child) {
            array_push($fields, ...$child->fields());
        }

        return $fields;
    }

    /** @param  string|array<string, string>  $description */
    public function description(string|array $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title !== null ? Label::from($this->title)->resolve() : null;
    }

    public function getDescription(): ?string
    {
        return $this->description !== null ? Label::from($this->description)->resolve() : null;
    }

    /** View partial name under dk::livewire.form. */
    abstract public function view(): string;
}

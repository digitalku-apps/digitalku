<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings;

use Closure;
use Digitalku\Core\Support\Label;

/**
 * A card groups related fields and is saved as one unit.
 *
 * @method Field text(string $name)
 * @method Field textarea(string $name)
 * @method Field number(string $name)
 * @method Field email(string $name)
 * @method Field url(string $name)
 * @method Field toggle(string $name)
 * @method Field select(string $name)
 * @method Field multiselect(string $name)
 * @method Field radio(string $name)
 * @method Field color(string $name)
 * @method Field image(string $name)
 * @method Field file(string $name)
 * @method Field secret(string $name)
 * @method Field json(string $name)
 * @method Field timezone(string $name)
 * @method Field locale(string $name)
 * @method Field currency(string $name)
 * @method Field code(string $name)
 * @method Field custom(string $name)
 */
final class Card
{
    /** @var array<string, Field> */
    private array $fields = [];

    /** @var array<string, array{label: Label, handler: class-string}> */
    private array $actions = [];

    private ?Label $description = null;

    /** @var list<string> */
    private array $keywords = [];

    private ?string $view = null;

    private ?string $permission = null;

    private bool $confirmPassword = false;

    /** @var list<Closure(array<string, mixed>): void> */
    private array $saved = [];

    public function __construct(
        public readonly string $category,
        public readonly string $key,
        public readonly Label $label,
    ) {}

    /** @param list<mixed> $arguments */
    public function __call(string $type, array $arguments): Field
    {
        return $this->field((string) $arguments[0], $type);
    }

    public function field(string $name, string $type): Field
    {
        $field = new Field($name, $type);
        $field->key = "{$this->category}.{$this->key}.{$name}";

        return $this->fields[$name] = $field;
    }

    /** @param string|array<string, string> $description */
    public function description(string|array $description): self
    {
        $this->description = Label::from($description);

        return $this;
    }

    /**
     * A button on the card (e.g. "Send test email"). The handler is invoked
     * with the card's current values and returns a message.
     *
     * @param  string|array<string, string>  $label
     * @param  class-string  $handler
     */
    public function action(string $name, string|array $label, string $handler): self
    {
        $this->actions[$name] = ['label' => Label::from($label), 'handler' => $handler];

        return $this;
    }

    /** @param list<string> $keywords Extra search terms. */
    public function keywords(array $keywords): self
    {
        $this->keywords = [...$this->keywords, ...$keywords];

        return $this;
    }

    /** @return array<string, Field> */
    public function fields(): array
    {
        return $this->fields;
    }

    /** @return array<string, array{label: Label, handler: class-string}> */
    public function actions(): array
    {
        return $this->actions;
    }

    public function getDescription(): ?string
    {
        return $this->description?->resolve();
    }

    public function descriptionObject(): ?Label
    {
        return $this->description;
    }

    /** @return list<string> */
    public function getKeywords(): array
    {
        return $this->keywords;
    }

    /**
     * Blade view rendered inside the card below the fields (custom UI,
     * e.g. the theme picker). Receives $card, $category and $state (current form values).
     */
    public function view(string $view): self
    {
        $this->view = $view;

        return $this;
    }

    /** Extra permission needed for this card on top of the category's. */
    public function permission(string $permission): self
    {
        $this->permission = $permission;

        return $this;
    }

    /** Ask for the password before saving this card. */
    public function confirmPassword(bool $confirm = true): self
    {
        $this->confirmPassword = $confirm;

        return $this;
    }

    /**
     * Called after the card was saved from the settings page, with the new
     * values (short field names).
     *
     * @param  Closure(array<string, mixed>): void  $callback
     */
    public function saved(Closure $callback): self
    {
        $this->saved[] = $callback;

        return $this;
    }

    public function getView(): ?string
    {
        return $this->view;
    }

    public function getPermission(): ?string
    {
        return $this->permission;
    }

    public function requiresPasswordConfirmation(): bool
    {
        return $this->confirmPassword;
    }

    /** @param array<string, mixed> $values */
    public function fireSaved(array $values): void
    {
        foreach ($this->saved as $callback) {
            $callback($values);
        }
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings;

use Closure;
use Digitalku\Core\Support\Label;

final class Category
{
    /** @var array<string, Card> */
    private array $cards = [];

    private ?string $icon = null;

    private int $order = 100;

    private ?string $permission = null;

    private bool $confirmPassword = false;

    public function __construct(
        public readonly string $key,
        public readonly Label $label,
    ) {}

    /**
     * @param  string|array<string, string>  $label
     * @param  Closure(Card): void|null  $define
     */
    public function card(string $key, string|array $label, ?Closure $define = null): self
    {
        $card = $this->cards[$key] ??= new Card($this->key, $key, Label::from($label));

        if ($define !== null) {
            $define($card);
        }

        return $this;
    }

    public function icon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function order(int $order): self
    {
        $this->order = $order;

        return $this;
    }

    public function permission(string $permission): self
    {
        $this->permission = $permission;

        return $this;
    }

    /** Require password confirmation before saving cards in this category. */
    public function confirmPassword(bool $confirm = true): self
    {
        $this->confirmPassword = $confirm;

        return $this;
    }

    /** @return array<string, Card> */
    public function cards(): array
    {
        return $this->cards;
    }

    public function getCard(string $key): ?Card
    {
        return $this->cards[$key] ?? null;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getOrder(): int
    {
        return $this->order;
    }

    public function getPermission(): ?string
    {
        return $this->permission;
    }

    public function requiresPasswordConfirmation(): bool
    {
        return $this->confirmPassword;
    }
}

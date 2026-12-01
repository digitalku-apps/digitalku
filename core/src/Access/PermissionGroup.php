<?php

declare(strict_types=1);

namespace Digitalku\Core\Access;

use Digitalku\Core\Support\Label;

/**
 * Permissions of one module, organised by resource:
 *   {group}.{resource}.{action}   e.g. payment.transactions.view
 */
final class PermissionGroup
{
    /** @var array<string, array{label: Label|null, actions: list<string>}> */
    private array $resources = [];

    public function __construct(
        public readonly string $key,
        public readonly Label $label,
    ) {}

    /**
     * @param  list<string>  $actions
     * @param  string|array<string, string>|null  $label
     */
    public function resource(string $resource, array $actions, string|array|null $label = null): self
    {
        $existing = $this->resources[$resource]['actions'] ?? [];

        $this->resources[$resource] = [
            'label' => $label !== null ? Label::from($label) : ($this->resources[$resource]['label'] ?? null),
            'actions' => array_values(array_unique([...$existing, ...$actions])),
        ];

        return $this;
    }

    /**
     * @return array<string, array{label: Label|null, actions: list<string>}>
     */
    public function resources(): array
    {
        return $this->resources;
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        $names = [];

        foreach ($this->resources as $resource => $definition) {
            foreach ($definition['actions'] as $action) {
                $names[] = "{$this->key}.{$resource}.{$action}";
            }
        }

        return $names;
    }
}

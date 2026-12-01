<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Table;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * What a table export needs: title, columns and the query exactly as the user
 * sees it (data scope, search, filters, sort). The state can be stored and
 * restored later (queued exports) with restore().
 */
final class ExportSource
{
    /**
     * @param  class-string<DataTable>  $table
     * @param  array{search: string, sort: string, direction: string, filters: array<string, string>, hidden: list<string>}  $state
     * @param  list<Column>  $columns
     * @param  Closure(): Builder<covariant Model>  $query
     */
    public function __construct(
        public readonly string $table,
        public readonly array $state,
        public readonly string $title,
        public readonly array $columns,
        private readonly Closure $query,
    ) {}

    /** @return Builder<covariant Model> */
    public function query(): Builder
    {
        return ($this->query)();
    }

    /** @return list<string> */
    public function headings(): array
    {
        return array_map(fn (Column $c) => $c->getLabel(), $this->columns);
    }

    /** @return list<string|int|float|null> */
    public function row(Model $record): array
    {
        return array_map(fn (Column $c) => $c->exportValue($record), $this->columns);
    }

    public static function fromTable(DataTable $table): self
    {
        // exportSource() is protected so the browser cannot call it as a Livewire action.
        return Closure::bind(fn (): ExportSource => $this->exportSource(), $table, $table::class)();
    }

    /**
     * Rebuild the export for a table class and stored state (e.g. in a queued job,
     * after the job authenticated as the user who asked for it).
     *
     * @param  array<string, mixed>  $state
     */
    public static function restore(string $table, array $state): self
    {
        if (! is_subclass_of($table, DataTable::class)) {
            throw new InvalidArgumentException("{$table} is not a data table.");
        }
        /** @var DataTable $component */
        $component = app($table);
        $component->search = (string) ($state['search'] ?? '');
        $component->sort = (string) ($state['sort'] ?? '');
        $component->direction = ($state['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
        $component->filters = array_map('strval', array_filter((array) ($state['filters'] ?? []), 'is_scalar'));
        $component->hiddenColumns = array_values(array_map('strval', (array) ($state['hidden'] ?? [])));

        return self::fromTable($component);
    }
}

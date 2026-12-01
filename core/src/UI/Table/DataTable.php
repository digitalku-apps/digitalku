<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Table;

use Digitalku\Core\Settings\Preferences;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Livewire table builder: search, filters (quick + drawer), sort, pagination,
 * column picker (remembered per user), row & bulk actions, state in the URL,
 * cards on phones.
 */
abstract class DataTable extends Component
{
    use WithPagination;

    /** @var list<int> */
    public const PER_PAGE_OPTIONS = [10, 15, 25, 50, 100];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $sort = '';

    #[Url(as: 'dir', except: 'asc')]
    public string $direction = 'asc';

    /** @var array<string, string> */
    #[Url(as: 'f', except: [])]
    public array $filters = [];

    #[Url(as: 'pp', except: 15)]
    public int $perPage = 15;

    /** @var list<string> selected primary keys */
    public array $selected = [];

    /** @var list<string> */
    public array $hiddenColumns = [];

    /** @return Builder<covariant Model> */
    abstract protected function query(): Builder;

    /** @return list<Column> */
    abstract protected function columns(): array;

    /** @return list<Filter> */
    protected function filters(): array
    {
        return [];
    }

    /** @return list<Action> */
    protected function actions(): array
    {
        return [];
    }

    /** @return list<BulkAction> */
    protected function bulkActions(): array
    {
        return [];
    }

    /**
     * Restrict rows to what the current user may see (data scope).
     *
     * @param  Builder<covariant Model>  $query
     * @return Builder<covariant Model>
     */
    protected function scope(Builder $query): Builder
    {
        return $query;
    }

    /**
     * Offer Export (Excel/CSV/PDF) when an exporter module is installed.
     * Return false, true (anyone who sees the table) or a permission name.
     */
    protected function exportable(): bool|string
    {
        return false;
    }

    /** Title of exported files and PDF headings. */
    protected function exportTitle(): string
    {
        return Str::headline(Str::of(static::class)->afterLast('\\')->beforeLast('Table')->toString());
    }

    /** Key used to remember per-user table state. */
    protected function tableKey(): string
    {
        return Str::of(static::class)->afterLast('\\')->snake()->toString();
    }

    protected function emptyMessage(): string
    {
        return __('dk::ui.table.empty');
    }

    public function mount(): void
    {
        $user = $this->currentUser();
        $default = array_values(array_map(fn (Column $c) => $c->name, array_filter($this->columns(), fn (Column $c) => $c->isHiddenByDefault())));

        $this->hiddenColumns = $user === null
            ? $default
            : array_values((array) app(Preferences::class)->ui($user, 'table.'.$this->tableKey().'.hidden', $default));

        if (! in_array($this->perPage, self::PER_PAGE_OPTIONS, true)) {
            $this->perPage = 15;
        }
    }

    public function updated(string $property): void
    {
        if ($property === 'search' || $property === 'perPage' || str_starts_with($property, 'filters')) {
            if (! in_array($this->perPage, self::PER_PAGE_OPTIONS, true)) {
                $this->perPage = 15;
            }
            $this->filters = array_filter($this->filters, fn (string $v) => $v !== '');
            $this->selected = [];
            $this->resetPage();
        }
    }

    /** Re-render after a form saved (rows changed). */
    #[On('dk-form-saved')]
    public function refreshRows(): void {}

    public function sortBy(string $column): void
    {
        $definition = $this->column($column);
        if ($definition === null || ! $definition->isSortable()) {
            return;
        }

        if ($this->sort === $column) {
            $this->direction = $this->direction === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sort = $column;
            $this->direction = 'asc';
        }
    }

    public function toggleColumn(string $name): void
    {
        $column = $this->column($name);
        if ($column === null || ! $column->isToggleable()) {
            return;
        }

        $this->hiddenColumns = in_array($name, $this->hiddenColumns, true)
            ? array_values(array_diff($this->hiddenColumns, [$name]))
            : [...$this->hiddenColumns, $name];

        if (($user = $this->currentUser()) !== null) {
            app(Preferences::class)->setUi($user, 'table.'.$this->tableKey().'.hidden', $this->hiddenColumns);
        }
    }

    public function removeFilter(string $name): void
    {
        unset($this->filters[$name]);
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->filters = [];
        $this->search = '';
        $this->resetPage();
    }

    public function runAction(string $name, string|int $id): mixed
    {
        $action = collect($this->actions())->first(fn (Action $a) => $a->name === $name);
        abort_if($action === null || ! $action->hasHandler(), 404);

        $record = $this->scopedQuery()->findOrFail($id);
        abort_unless($action->allowed($record), 403);

        return $action->run($record);
    }

    public function runBulkAction(string $name): mixed
    {
        $action = collect($this->bulkActions())->first(fn (BulkAction $a) => $a->name === $name);
        abort_if($action === null || ! $action->hasHandler(), 404);
        abort_unless($action->allowed(), 403);

        $query = $this->scopedQuery();
        $records = $query->whereIn($query->getModel()->getQualifiedKeyName(), $this->selected)->get();
        $this->selected = [];

        return $action->run($records);
    }

    public function runExport(string $format): mixed
    {
        abort_unless($this->canExport(), 403);

        return app(TableExporter::class)->export(ExportSource::fromTable($this), $format);
    }

    protected function canExport(): bool
    {
        $exportable = $this->exportable();
        if ($exportable === false || ! app(TableExporter::class)->available()) {
            return false;
        }

        return $exportable === true || (auth()->user()?->can($exportable) ?? false);
    }

    protected function exportSource(): ExportSource
    {
        $columns = array_values(array_filter($this->columns(), fn (Column $c) => $c->isExportable() && ! in_array($c->name, $this->hiddenColumns, true)));
        $relations = collect($columns)->filter->isRelation()
            ->map(fn (Column $c) => Str::before($c->relationName(), '.'))->unique()->values()->all();

        return new ExportSource(
            static::class,
            ['search' => $this->search, 'sort' => $this->sort, 'direction' => $this->direction, 'filters' => $this->filters, 'hidden' => $this->hiddenColumns],
            $this->exportTitle(),
            $columns,
            fn () => $this->filteredQuery()->with($relations),
        );
    }

    public function render(): View
    {
        $columns = $this->columns();

        return view('dk::livewire.data-table', [
            'rows' => $this->rows(),
            'columns' => $columns,
            'visibleColumns' => array_values(array_filter($columns, fn (Column $c) => ! in_array($c->name, $this->hiddenColumns, true))),
            'quickFilters' => array_values(array_filter($this->filters(), fn (Filter $f) => ! $f->isAdvanced())),
            'advancedFilters' => array_values(array_filter($this->filters(), fn (Filter $f) => $f->isAdvanced())),
            'activeFilters' => $this->activeFilters(),
            'actions' => $this->actions(),
            'bulkActions' => array_values(array_filter($this->bulkActions(), fn (BulkAction $a) => $a->allowed())),
            'searchable' => collect($columns)->contains(fn (Column $c) => $c->isSearchable()),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'emptyMessage' => $this->emptyMessage(),
            'tableId' => 'dk-table-'.$this->getId(),
            'toolbarView' => $this->toolbarView(),
            'exportFormats' => $this->canExport() ? app(TableExporter::class)->formats() : [],
        ]);
    }

    /** @return LengthAwarePaginator<int, Model> */
    protected function rows(): LengthAwarePaginator
    {
        $query = $this->filteredQuery();

        $relations = collect($this->columns())->filter->isRelation()
            ->map(fn (Column $c) => Str::before($c->relationName(), '.'))->unique()->values()->all();
        if ($relations !== []) {
            $query->with($relations);
        }

        return $query->paginate($this->perPage);
    }

    /**
     * Scope, search, filters and sort as currently shown (for exports).
     *
     * @return Builder<covariant Model>
     */
    protected function filteredQuery(): Builder
    {
        $query = $this->scopedQuery();
        $this->applySearch($query);

        $filters = collect($this->filters())->keyBy(fn (Filter $f) => $f->key());
        foreach ($this->filters as $name => $value) {
            if (($filter = $filters->get($name)) instanceof Filter && $value !== '') {
                $filter->apply($query, (string) $value);
            }
        }

        $sort = $this->column($this->sort);
        if ($sort !== null && $sort->isSortable()) {
            $query->orderBy($sort->name, $this->direction === 'desc' ? 'desc' : 'asc');
        } else {
            $this->defaultOrder($query);
        }

        return $query;
    }

    /**
     * Order used when the user has not picked a sort column.
     *
     * @param  Builder<covariant Model>  $query
     */
    protected function defaultOrder(Builder $query): void {}

    /** Extra toolbar buttons (Blade view name, receives the component as $table). */
    protected function toolbarView(): ?string
    {
        return null;
    }

    /** @return Builder<covariant Model> */
    protected function scopedQuery(): Builder
    {
        return $this->scope($this->query());
    }

    /** @param  Builder<covariant Model>  $query */
    protected function applySearch(Builder $query): void
    {
        $term = trim($this->search);
        $searchable = array_filter($this->columns(), fn (Column $c) => $c->isSearchable());

        if ($term === '' || $searchable === []) {
            return;
        }

        $query->where(function (Builder $q) use ($searchable, $term) {
            foreach ($searchable as $column) {
                if ($column->isRelation()) {
                    $q->orWhereHas($column->relationName(), fn (Builder $r) => $r->whereLike($column->attributeName(), '%'.$term.'%'));
                } else {
                    $q->orWhereLike($column->name, '%'.$term.'%');
                }
            }
        });
    }

    /** @return list<array{name: string, label: string, value: string}> name = filter key */
    protected function activeFilters(): array
    {
        $active = [];
        foreach ($this->filters() as $filter) {
            $value = $this->filters[$filter->key()] ?? '';
            if ($value !== '') {
                $active[] = ['name' => $filter->key(), 'label' => $filter->getLabel(), 'value' => $filter->valueLabel((string) $value)];
            }
        }

        return $active;
    }

    protected function column(string $name): ?Column
    {
        return collect($this->columns())->first(fn (Column $c) => $c->name === $name);
    }

    private function currentUser(): ?Authenticatable
    {
        return auth()->user();
    }
}

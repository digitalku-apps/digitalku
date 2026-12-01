@if ($paginator->hasPages())
    @php $page = $paginator->currentPage(); $last = $paginator->lastPage(); $name = $paginator->getPageName(); @endphp
    <nav role="navigation" aria-label="{{ __('dk::ui.table.pagination') }}" class="flex items-center gap-1">
        <button type="button" wire:click="previousPage('{{ $name }}')" @disabled($paginator->onFirstPage())
                class="inline-flex size-8 items-center justify-center rounded-md hover:bg-gray-100 disabled:opacity-40 dark:hover:bg-gray-800" aria-label="{{ __('pagination.previous') }}">
            <x-dk::icon name="chevron-left" class="size-4 rtl:rotate-180" />
        </button>
        @foreach (collect([1, $page - 1, $page, $page + 1, $last])->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values() as $i => $p)
            @if ($i > 0 && $p - $prev > 1)<span class="px-1 text-gray-400">…</span>@endif
            @php $prev = $p; @endphp
            <button type="button" wire:click="gotoPage({{ $p }}, '{{ $name }}')" wire:key="page-{{ $p }}" @if ($p === $page) aria-current="page" @endif
                    @class(['inline-flex h-8 min-w-8 items-center justify-center rounded-md px-2 text-sm',
                            'bg-primary-600 text-primary-fg' => $p === $page,
                            'hover:bg-gray-100 dark:hover:bg-gray-800' => $p !== $page])>{{ $p }}</button>
        @endforeach
        <button type="button" wire:click="nextPage('{{ $name }}')" @disabled(! $paginator->hasMorePages())
                class="inline-flex size-8 items-center justify-center rounded-md hover:bg-gray-100 disabled:opacity-40 dark:hover:bg-gray-800" aria-label="{{ __('pagination.next') }}">
            <x-dk::icon name="chevron-right" class="size-4 rtl:rotate-180" />
        </button>
    </nav>
@endif

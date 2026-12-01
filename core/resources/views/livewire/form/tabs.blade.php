@php
    $tabs = $layout->tabs();
    $tabErrors = array_map(fn ($tab) => collect($tab->fields())->contains(fn ($f) => $errors->has('data.'.$f->name) || $errors->has('data.'.$f->name.'.*') || $errors->has('uploads.'.$f->name)), $tabs);
    $firstError = array_search(true, $tabErrors, true);
@endphp
<div x-data="{ tab: {{ $firstError === false ? 0 : $firstError }} }">
    <div role="tablist" class="mb-4 flex gap-1 overflow-x-auto border-b border-gray-200 dark:border-gray-800">
        @foreach ($tabs as $i => $tab)
            <button type="button" role="tab" @click="tab = {{ $i }}" :aria-selected="tab === {{ $i }}"
                    :class="tab === {{ $i }} ? 'border-primary-600 text-primary-700 dark:text-primary-300' : 'border-transparent text-gray-500 hover:text-gray-800 dark:hover:text-gray-200'"
                    class="-mb-px inline-flex items-center gap-1.5 whitespace-nowrap border-b-2 px-3 py-2 text-sm font-medium">
                {{ $tab->getTitle() }}
                @if ($tabErrors[$i])<span class="size-1.5 rounded-full bg-danger-500" aria-label="{{ __('dk::ui.form.has_errors') }}"></span>@endif
            </button>
        @endforeach
    </div>
    @foreach ($tabs as $i => $tab)
        <div role="tabpanel" x-show="tab === {{ $i }}" @if ($i > 0) x-cloak @endif>
            @include('dk::livewire.form.tab', ['layout' => $tab])
        </div>
    @endforeach
</div>

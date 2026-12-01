<fieldset class="space-y-4">
    @if ($layout->getTitle())
        <legend class="mb-1 w-full border-b border-gray-200 pb-2 dark:border-gray-800">
            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $layout->getTitle() }}</span>
            @if ($layout->getDescription())<span class="block text-xs text-gray-500">{{ $layout->getDescription() }}</span>@endif
        </legend>
    @endif
    @foreach ($layout->children as $child)
        @include('dk::livewire.form.node', ['node' => $child])
    @endforeach
</fieldset>

<form id="{{ $formId }}" wire:submit="submit" data-dk-form class="space-y-6" novalidate>
    @foreach ($schema as $node)
        @include('dk::livewire.form.node', ['node' => $node])
    @endforeach
</form>

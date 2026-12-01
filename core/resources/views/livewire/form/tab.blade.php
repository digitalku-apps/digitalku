<div class="space-y-4">
    @foreach ($layout->children as $child)
        @include('dk::livewire.form.node', ['node' => $child])
    @endforeach
</div>

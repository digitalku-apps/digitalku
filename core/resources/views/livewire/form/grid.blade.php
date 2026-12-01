@php
    $cols = [1 => 'sm:grid-cols-1', 2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3', 4 => 'sm:grid-cols-4'][$layout->columns];
@endphp
<div class="grid grid-cols-1 gap-4 {{ $cols }}">
    @foreach ($layout->children as $child)
        @php
            $span = $child instanceof \Digitalku\Core\UI\Form\Field ? $child->getSpan() : 'full';
            $spanClass = match (true) {
                $span === 'full' => 'sm:col-span-full',
                $span === 2 => 'sm:col-span-2',
                $span === 3 => 'sm:col-span-3',
                default => '',
            };
        @endphp
        <div class="{{ $spanClass }}">@include('dk::livewire.form.node', ['node' => $child])</div>
    @endforeach
</div>

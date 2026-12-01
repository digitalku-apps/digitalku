@if ($node instanceof \Digitalku\Core\UI\Form\Field)
    @include('dk::livewire.form.field', ['field' => $node])
@else
    @include('dk::livewire.form.'.$node->view(), ['layout' => $node])
@endif

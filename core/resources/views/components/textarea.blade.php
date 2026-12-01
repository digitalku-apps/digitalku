@props(['name' => null, 'label' => null, 'help' => null, 'id' => null, 'rows' => 4, 'required' => false])
@php
    $id ??= $name ? 'dk-'.str_replace(['.', '[', ']'], '-', $name) : null;
    $error = $name && isset($errors) ? $errors->first($name) : null;
@endphp
<x-dk::field :label="$label" :for="$id" :help="$help" :error="$error" :required="$required">
    <textarea rows="{{ $rows }}" @if ($name) name="{{ $name }}" @endif @if ($id) id="{{ $id }}" @endif @required($required)
              {{ $attributes->class(['dk-input', 'dk-input-invalid' => $error]) }}>{{ $slot }}</textarea>
</x-dk::field>

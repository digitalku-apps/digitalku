@props(['name' => null, 'label' => null, 'help' => null, 'type' => 'text', 'id' => null, 'required' => false])
@php
    $id ??= $name ? 'dk-'.str_replace(['.', '[', ']'], '-', $name) : null;
    $error = $name && isset($errors) ? $errors->first($name) : null;
@endphp
<x-dk::field :label="$label" :for="$id" :help="$help" :error="$error" :required="$required">
    <input type="{{ $type }}" @if ($name) name="{{ $name }}" @endif @if ($id) id="{{ $id }}" @endif @required($required)
           @if ($error) aria-invalid="true" @endif
           {{ $attributes->class(['dk-input', 'dk-input-invalid' => $error]) }}>
</x-dk::field>

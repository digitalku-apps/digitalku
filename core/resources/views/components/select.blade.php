@props(['name' => null, 'label' => null, 'help' => null, 'id' => null, 'options' => [], 'placeholder' => null, 'selected' => null, 'required' => false])
@php
    $id ??= $name ? 'dk-'.str_replace(['.', '[', ']'], '-', $name) : null;
    $error = $name && isset($errors) ? $errors->first($name) : null;
@endphp
<x-dk::field :label="$label" :for="$id" :help="$help" :error="$error" :required="$required">
    <select @if ($name) name="{{ $name }}" @endif @if ($id) id="{{ $id }}" @endif @required($required)
            {{ $attributes->class(['dk-input pe-9', 'dk-input-invalid' => $error]) }}>
        @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) $selected === (string) $value)>{{ $text }}</option>
        @endforeach
        {{ $slot }}
    </select>
</x-dk::field>

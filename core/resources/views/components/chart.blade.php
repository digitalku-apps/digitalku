{{--
    <x-dk::chart type="line" :labels="['Jan', 'Feb']" :series="[['name' => 'Mahasiswa', 'data' => [10, 20], 'fill' => true]]" />
    type: line | bar | doughnut | pie | radar | polarArea
--}}
@props(['type' => 'line', 'labels' => [], 'series' => [], 'height' => 280, 'options' => [], 'label' => null])
@php $config = ['type' => $type, 'labels' => array_values($labels), 'series' => array_values($series), 'options' => (object) $options]; @endphp
<div x-data="dkChart({{ Js::from($config) }})" wire:ignore {{ $attributes->class('relative w-full') }} style="height: {{ (int) $height }}px">
    <canvas x-ref="canvas" role="img" aria-label="{{ $label ?? __('dk::ui.chart') }}"></canvas>
</div>

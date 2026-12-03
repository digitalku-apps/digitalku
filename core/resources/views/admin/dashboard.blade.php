@php
    $widgets = app(\Digitalku\Core\Dashboard\WidgetRegistry::class)->forUser(auth()->user());
    $spans = [1 => 'xl:col-span-1', 2 => 'xl:col-span-2', 3 => 'xl:col-span-3', 4 => 'xl:col-span-4'];
@endphp
<x-dk::layouts.admin :title="__('dk::menu.dashboard')">
    @if ($widgets === [])
        <x-dk::card><x-dk::empty-state icon="layout-dashboard" :title="__('dk::ui.dashboard_welcome')" :description="__('dk::ui.dashboard_empty')" /></x-dk::card>
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            @foreach ($widgets as $widget)
                <div @class([$spans[$widget->getWidth()], 'md:col-span-2' => $widget->getWidth() >= 2]) data-widget="{{ $widget->key }}" data-help="{{ __('dk::help.widget') }}">
                    @if ($widget->getLivewire())
                        @livewire($widget->getLivewire(), $widget->getData(), key('widget-'.$widget->key))
                    @elseif ($widget->getView())
                        @include($widget->getView(), $widget->getData())
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</x-dk::layouts.admin>

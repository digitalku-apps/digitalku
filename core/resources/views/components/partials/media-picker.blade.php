{{-- "Choose from media" drawer; only rendered when a module registered a picker (see Digitalku\Core\UI\MediaPicker). --}}
@php($picker = app(\Digitalku\Core\UI\MediaPicker::class))
@if ($picker->available())
    <x-dk::drawer :name="\Digitalku\Core\UI\MediaPicker::DRAWER" :title="__('dk::ui.form.media_picker')" size="xl" :confirm-dirty="false" data-dk-media-picker>
        @livewire($picker->component(), ['mode' => 'pick', 'lazy' => true], key('dk-media-picker'))
    </x-dk::drawer>
@endif

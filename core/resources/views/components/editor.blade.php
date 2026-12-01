{{--
    Rich text editor (Tiptap). Livewire: <x-dk::editor model="data.body" />
    Plain form: <x-dk::editor name="body" :value="$html" />
    Always sanitize on the server: Digitalku\Core\Support\HtmlSanitizer::clean($html)
--}}
@props(['model' => null, 'name' => null, 'value' => '', 'placeholder' => null, 'id' => null, 'invalid' => false])
@php
    $labels = ['link' => __('dk::ui.editor.link_prompt'), 'image' => __('dk::ui.editor.image_prompt'), 'youtube' => __('dk::ui.editor.youtube_prompt')];
    $source = $model ? '$wire.entangle('.Js::from($model)->toHtml().')' : Js::from((string) $value)->toHtml();
    $buttons = [
        [['bold', "run('toggleBold')", 'bold'], ['italic', "run('toggleItalic')", 'italic'], ['underline', "run('toggleUnderline')", 'underline'], ['strike', "run('toggleStrike')", 'strikethrough']],
        [['h2', "run('toggleHeading', { level: 2 })", 'heading-2'], ['h3', "run('toggleHeading', { level: 3 })", 'heading-3']],
        [['bullet', "run('toggleBulletList')", 'list'], ['ordered', "run('toggleOrderedList')", 'list-ordered'], ['quote', "run('toggleBlockquote')", 'quote'], ['code', "run('toggleCodeBlock')", 'code']],
        [['left', "run('setTextAlign', 'left')", 'align-left'], ['center', "run('setTextAlign', 'center')", 'align-center'], ['right', "run('setTextAlign', 'right')", 'align-right']],
    ];
    $btn = 'inline-flex size-8 items-center justify-center rounded text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800';
    $on = 'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300';
@endphp
<div x-data="dkEditor({ model: {!! $source !!}, placeholder: {{ Js::from($placeholder) }}, labels: {{ Js::from($labels) }} })"
     {{ $attributes->class(['overflow-hidden rounded-md border bg-white dark:bg-gray-900', 'border-danger-500' => $invalid, 'border-gray-300 dark:border-gray-700' => ! $invalid]) }}>
    <div class="flex flex-wrap items-center gap-0.5 border-b border-gray-200 bg-gray-50 p-1 dark:border-gray-800 dark:bg-gray-800/50" role="toolbar" aria-label="{{ __('dk::ui.editor.toolbar') }}">
        @foreach ($buttons as $group)
            @foreach ($group as [$key, $expression, $icon])
                <button type="button" class="{{ $btn }}" :class="state.{{ $key }} && '{{ $on }}'" :aria-pressed="!!state.{{ $key }}"
                        @click="{{ $expression }}" title="{{ __('dk::ui.editor.'.$key) }}" aria-label="{{ __('dk::ui.editor.'.$key) }}">
                    <x-dk::icon :name="$icon" class="size-4" />
                </button>
            @endforeach
            <span class="mx-1 h-5 w-px bg-gray-200 dark:bg-gray-700"></span>
        @endforeach
        <button type="button" class="{{ $btn }}" :class="state.link && '{{ $on }}'" @click="link()" title="{{ __('dk::ui.editor.link') }}" aria-label="{{ __('dk::ui.editor.link') }}"><x-dk::icon name="link" class="size-4" /></button>
        <button type="button" class="{{ $btn }}" @click="image()" title="{{ __('dk::ui.editor.image') }}" aria-label="{{ __('dk::ui.editor.image') }}"><x-dk::icon name="image" class="size-4" /></button>
        <button type="button" class="{{ $btn }}" @click="youtube()" title="YouTube" aria-label="YouTube"><x-dk::icon name="youtube" class="size-4" /></button>
        <button type="button" class="{{ $btn }}" :class="state.table && '{{ $on }}'" @click="table()" title="{{ __('dk::ui.editor.table') }}" aria-label="{{ __('dk::ui.editor.table') }}"><x-dk::icon name="table" class="size-4" /></button>
        <span class="mx-1 h-5 w-px bg-gray-200 dark:bg-gray-700"></span>
        <button type="button" class="{{ $btn }}" @click="run('undo')" title="{{ __('dk::ui.editor.undo') }}" aria-label="{{ __('dk::ui.editor.undo') }}"><x-dk::icon name="undo-2" class="size-4" /></button>
        <button type="button" class="{{ $btn }}" @click="run('redo')" title="{{ __('dk::ui.editor.redo') }}" aria-label="{{ __('dk::ui.editor.redo') }}"><x-dk::icon name="redo-2" class="size-4" /></button>
    </div>
    <div wire:ignore x-ref="content" @if ($id) id="{{ $id }}" @endif></div>
    <div x-show="!ready" class="min-h-40 px-3 py-2 text-sm text-gray-400">{{ __('dk::ui.loading') }}</div>
    @if ($name)<input type="hidden" name="{{ $name }}" :value="value">@endif
</div>

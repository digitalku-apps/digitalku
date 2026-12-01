@php
    use Illuminate\Support\Facades\Storage;
    $path = ($field->isUpload() ? 'uploads.' : 'data.').$field->name;
    $id = 'f-'.$formId.'-'.str_replace('.', '-', $field->name);
    $error = $errors->first($path) ?: ($field->isTranslatable() ? collect($locales)->map(fn ($l) => $errors->first($path.'.'.$l))->filter()->first() : null);
    $required = $field->isRequired($creating);
    $visible = $field->getVisibleWhen();
    $live = in_array($field->type, ['select', 'radio', 'checkbox', 'toggle', 'multiselect', 'color'], true) ? 'wire:model.live' : 'wire:model.blur';
    $inputClass = 'dk-input'.($error ? ' dk-input-invalid' : '');
@endphp
<div wire:key="field-{{ $field->name }}"
     @if ($visible) x-show="((v, wants) => Array.isArray(v) ? v.map(String).some(x => wants.includes(x)) : wants.includes(typeof v === 'boolean' ? String(v ? 1 : 0) : String(v ?? '')))($wire.data[{{ Js::from($visible[0]) }}], {{ Js::from(array_map(fn ($w) => is_bool($w) ? ($w ? '1' : '0') : (string) $w, (array) $visible[1])) }})" x-cloak @endif>
    @if ($field->getComponent())
        @include($field->getComponent(), ['field' => $field, 'path' => $path, 'id' => $id, 'error' => $error])
    @elseif (in_array($field->type, ['checkbox', 'toggle'], true))
        @if ($field->type === 'toggle')
            <x-dk::toggle :id="$id" :label="$field->getLabel()" :description="$field->getHelp()" wire:model.live="{{ $path }}" :disabled="$field->isDisabled()" />
        @else
            <x-dk::checkbox :id="$id" :label="$field->getLabel()" :description="$field->getHelp()" wire:model.live="{{ $path }}" :disabled="$field->isDisabled()" />
        @endif
        @if ($error)<p class="mt-1.5 text-xs text-danger-600 dark:text-danger-400">{{ $error }}</p>@endif
    @else
        <x-dk::field :label="$field->getLabel()" :for="$id" :help="$field->getHelp()" :error="$error" :required="$required">
            @if ($field->isTranslatable())
                <div x-data="{ locale: {{ Js::from($locales[0]) }} }">
                    <div class="mb-1.5 flex gap-1" role="tablist">
                        @foreach ($locales as $locale)
                            <button type="button" role="tab" @click="locale = '{{ $locale }}'" :aria-selected="locale === '{{ $locale }}'"
                                    :class="locale === '{{ $locale }}' ? 'bg-primary-600 text-primary-fg' : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300'"
                                    class="inline-flex items-center gap-1 rounded px-2 py-0.5 text-xs font-semibold uppercase">
                                {{ $locale }}
                                @if ($errors->has($path.'.'.$locale))<span class="size-1.5 rounded-full bg-danger-500"></span>@endif
                            </button>
                        @endforeach
                    </div>
                    @foreach ($locales as $locale)
                        <div x-show="locale === '{{ $locale }}'" @if (! $loop->first) x-cloak @endif
                             dir="{{ \Digitalku\Core\UI\Direction::for($locale) }}">
                            @if ($field->type === 'editor')
                                <x-dk::editor :model="$path.'.'.$locale" :id="$loop->first ? $id : $id.'-'.$locale" :invalid="$errors->has($path.'.'.$locale)" />
                            @elseif ($field->type === 'textarea')
                                <textarea id="{{ $loop->first ? $id : $id.'-'.$locale }}" wire:model.blur="{{ $path }}.{{ $locale }}" rows="{{ $field->getRows() }}" class="{{ $inputClass }}" @disabled($field->isDisabled())></textarea>
                            @else
                                <input type="text" id="{{ $loop->first ? $id : $id.'-'.$locale }}" wire:model.blur="{{ $path }}.{{ $locale }}" class="{{ $inputClass }}"
                                       @if ($field->getPlaceholder()) placeholder="{{ $field->getPlaceholder() }}" @endif @disabled($field->isDisabled())>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                @switch($field->type)
                    @case('editor')
                        <x-dk::editor :model="$path" :id="$id" :invalid="(bool) $error" :placeholder="$field->getPlaceholder()" />
                        @break
                    @case('textarea')
                        <textarea id="{{ $id }}" {{ $live }}="{{ $path }}" rows="{{ $field->getRows() }}" class="{{ $inputClass }}"
                                  @if ($field->getPlaceholder()) placeholder="{{ $field->getPlaceholder() }}" @endif @disabled($field->isDisabled())></textarea>
                        @break
                    @case('code')
                        <textarea id="{{ $id }}" wire:model.blur="{{ $path }}" rows="{{ max($field->getRows(), 8) }}" dir="ltr" spellcheck="false"
                                  data-language="{{ $field->getLanguage() }}" class="{{ $inputClass }} font-mono text-xs leading-relaxed"
                                  @keydown.tab.prevent="const el = $el, s = el.selectionStart; el.setRangeText('    ', s, el.selectionEnd, 'end'); el.dispatchEvent(new Event('input'))"
                                  @disabled($field->isDisabled())></textarea>
                        @break
                    @case('select')
                    @case('multiselect')
                        @php
                            $options = collect($field->getOptions())->map(fn ($label, $value) => ['value' => (string) $value, 'label' => (string) $label])->values();
                            $multiple = $field->type === 'multiselect';
                        @endphp
                        @if ($multiple || $field->isSearchable())
                            <div x-data="dkSelect({ model: $wire.entangle({{ Js::from($path) }}).live, options: {{ Js::from($options) }}, multiple: {{ $multiple ? 'true' : 'false' }} })"
                                 @click.outside="open = false" @keydown.escape.stop="open = false" class="relative">
                                <button type="button" id="{{ $id }}" @click="open = !open; $nextTick(() => $refs.search?.focus())" @disabled($field->isDisabled())
                                        class="{{ $inputClass }} flex min-h-9 flex-wrap items-center gap-1 text-start" aria-haspopup="listbox" :aria-expanded="open">
                                    <template x-if="multiple">
                                        <span class="flex flex-wrap gap-1">
                                            <template x-for="v in (value || [])" :key="v">
                                                <span class="inline-flex items-center gap-1 rounded bg-primary-50 px-1.5 py-0.5 text-xs text-primary-800 dark:bg-primary-950 dark:text-primary-200">
                                                    <span x-text="labelFor(v)"></span>
                                                    <span role="button" tabindex="-1" @click.stop="toggle(v)" class="opacity-60 hover:opacity-100">&times;</span>
                                                </span>
                                            </template>
                                        </span>
                                    </template>
                                    <span x-show="!multiple" x-text="labelFor(value) || @js(__('dk::ui.form.choose'))" :class="value ? '' : 'text-gray-400'"></span>
                                    <span x-show="multiple && !(value || []).length" class="text-gray-400">{{ __('dk::ui.form.choose') }}</span>
                                    <x-dk::icon name="chevrons-up-down" class="ms-auto size-4 shrink-0 text-gray-400" />
                                </button>
                                <div x-show="open" x-cloak x-transition.opacity class="absolute z-50 mt-1 w-full rounded-md border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-900">
                                    <div class="border-b border-gray-200 p-2 dark:border-gray-800">
                                        <input x-ref="search" x-model="query" type="search" class="dk-input h-8" placeholder="{{ __('dk::ui.table.search') }}"
                                               @keydown.enter.prevent="filtered[0] && toggle(filtered[0].value)">
                                    </div>
                                    <ul role="listbox" :aria-multiselectable="multiple" class="max-h-60 overflow-y-auto py-1">
                                        <template x-for="o in filtered" :key="o.value">
                                            <li role="option" :aria-selected="isSelected(o.value)" @click="toggle(o.value)"
                                                class="flex cursor-pointer items-center gap-2 px-3 py-2 text-sm hover:bg-gray-100 dark:hover:bg-gray-800">
                                                <span class="flex size-4 items-center justify-center text-primary-600" x-text="isSelected(o.value) ? '✓' : ''"></span>
                                                <span x-text="o.label"></span>
                                            </li>
                                        </template>
                                        <li x-show="!filtered.length" class="px-3 py-2 text-sm text-gray-400">{{ __('dk::ui.table.empty') }}</li>
                                    </ul>
                                </div>
                            </div>
                        @else
                            <select id="{{ $id }}" wire:model.live="{{ $path }}" class="{{ $inputClass }}" @disabled($field->isDisabled())>
                                <option value="">{{ __('dk::ui.form.choose') }}</option>
                                @foreach ($options as $option)<option value="{{ $option['value'] }}">{{ $option['label'] }}</option>@endforeach
                            </select>
                        @endif
                        @break
                    @case('radio')
                        <div class="flex flex-wrap gap-x-5 gap-y-2" role="radiogroup">
                            @foreach ($field->getOptions() as $value => $label)
                                <label class="inline-flex cursor-pointer items-center gap-2 text-sm">
                                    <input type="radio" wire:model.live="{{ $path }}" value="{{ $value }}" class="size-4 accent-primary-600" @disabled($field->isDisabled())> {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        @break
                    @case('color')
                        <div class="flex items-center gap-2">
                            <input type="color" wire:model.live="{{ $path }}" class="h-9 w-12 cursor-pointer rounded border border-gray-300 bg-transparent p-0.5 dark:border-gray-700" aria-label="{{ $field->getLabel() }}" @disabled($field->isDisabled())>
                            <input type="text" id="{{ $id }}" wire:model.blur="{{ $path }}" dir="ltr" maxlength="7" placeholder="#000000" class="{{ $inputClass }} w-32 font-mono" @disabled($field->isDisabled())>
                        </div>
                        @break
                    @case('file')
                    @case('image')
                        @php
                            $upload = $uploadsState[$field->name] ?? null;
                            $current = $dataState[$field->name] ?? null;
                            $picked = \Digitalku\Core\UI\MediaPicker::isUrl($upload) ? $upload : null;
                            $shown = $picked ?? (is_string($current) && $current !== '' ? $current : null);
                            $preview = null;
                            if ($field->type === 'image') {
                                if ($upload instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile && $upload->isPreviewable()) {
                                    $preview = $upload->temporaryUrl();
                                } elseif ($shown !== null) {
                                    $preview = \Digitalku\Core\UI\MediaPicker::isUrl($shown) ? $shown : Storage::disk($field->getDisk())->url($shown);
                                }
                            }
                            $canPick = $field->allowsMediaPicker() && ! $field->isDisabled() && app(\Digitalku\Core\UI\MediaPicker::class)->available();
                        @endphp
                        <label for="{{ $id }}" x-data="{ over: false }" @dragover.prevent="over = true" @dragleave="over = false" @drop="over = false"
                               :class="over ? 'border-primary-500 bg-primary-50 dark:bg-primary-950' : 'border-gray-300 dark:border-gray-700'"
                               class="relative flex cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed p-5 text-center text-sm text-gray-500 transition">
                            @if ($preview)
                                <img src="{{ $preview }}" alt="" class="max-h-32 rounded">
                            @else
                                <x-dk::icon :name="$field->type === 'image' ? 'image-up' : 'upload'" class="size-6 text-gray-400" />
                            @endif
                            <span class="max-w-full truncate">
                                @if ($upload instanceof \Illuminate\Http\UploadedFile){{ $upload->getClientOriginalName() }}
                                @elseif ($shown !== null){{ basename((string) parse_url($shown, PHP_URL_PATH)) }}
                                @else{{ __('dk::ui.form.drop_file') }}@endif
                            </span>
                            @if ($field->getAccept())<span class="text-xs text-gray-400">{{ strtoupper(implode(', ', $field->getAccept())) }}</span>@endif
                            <input type="file" id="{{ $id }}" wire:model="{{ $path }}" class="absolute inset-0 cursor-pointer opacity-0"
                                   @if ($field->getAccept()) accept="{{ collect($field->getAccept())->map(fn ($e) => '.'.$e)->implode(',') }}" @endif @disabled($field->isDisabled())>
                            <span wire:loading wire:target="{{ $path }}" class="text-xs text-primary-600">{{ __('dk::ui.loading') }}</span>
                        </label>
                        @if ($canPick)
                            <button type="button" class="mt-2 inline-flex items-center gap-1.5 text-sm font-medium text-primary-600 hover:text-primary-700 dark:text-primary-400"
                                    x-on:click="dk.media.pick((m) => $wire.set({{ Js::from($path) }}, m.url), { kind: {{ Js::from($field->type === 'image' ? 'image' : '') }} })">
                                <x-dk::icon name="images" class="size-4" /> {{ __('dk::ui.form.choose_media') }}
                            </button>
                        @endif
                        @break
                    @default
                        @php
                            $inputType = ['datetime' => 'datetime-local', 'text' => 'text'][$field->type] ?? $field->type;
                        @endphp
                        @if ($field->type === 'password')
                            <div x-data="{ show: false }" class="relative">
                                <input :type="show ? 'text' : 'password'" id="{{ $id }}" wire:model.blur="{{ $path }}" autocomplete="new-password" class="{{ $inputClass }} pe-10" @disabled($field->isDisabled())>
                                <button type="button" @click="show = !show" class="absolute inset-y-0 end-0 flex w-10 items-center justify-center text-gray-400 hover:text-gray-700" :aria-label="show ? @js(__('dk::ui.form.hide')) : @js(__('dk::ui.form.show'))">
                                    <span x-show="!show"><x-dk::icon name="eye" class="size-4" /></span>
                                    <span x-show="show" x-cloak><x-dk::icon name="eye-off" class="size-4" /></span>
                                </button>
                            </div>
                        @else
                            <input type="{{ $inputType }}" id="{{ $id }}" wire:model.blur="{{ $path }}" class="{{ $inputClass }}"
                                   @if ($field->getPlaceholder()) placeholder="{{ $field->getPlaceholder() }}" @endif
                                   @if (in_array($field->type, ['email', 'url', 'tel'], true)) dir="ltr" @endif
                                   @disabled($field->isDisabled())>
                        @endif
                @endswitch
            @endif
        </x-dk::field>
    @endif
</div>

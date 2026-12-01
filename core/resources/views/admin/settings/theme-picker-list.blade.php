<div class="space-y-4">
    @if ($themes === [] && $broken === [])
        <x-dk::empty-state icon="palette" :title="__('dk::theme.none')" :description="__('dk::theme.none_help')" />
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($themes as $theme)
            @php
                $errors = $manager->errors($theme);
                $isActive = $theme->name === $active;
                $warnRtl = ! $theme->rtl && $rtlActive !== [];
            @endphp
            <article wire:key="theme-{{ $theme->name }}" data-theme="{{ $theme->name }}"
                     @class(['flex flex-col overflow-hidden rounded-lg border', 'border-primary-500 ring-1 ring-primary-500' => $isActive, 'border-gray-200 dark:border-gray-800' => ! $isActive])>
                <div class="aspect-[4/3] bg-gray-100 dark:bg-gray-800">
                    @if ($theme->screenshot())
                        <img src="{{ route('dk.theme.asset', ['theme' => $theme->name, 'path' => 'screenshot']) }}?v={{ $theme->version }}" alt="" loading="lazy" class="size-full object-cover">
                    @else
                        <div class="flex size-full items-center justify-center text-gray-400"><x-dk::icon name="image" class="size-10" /></div>
                    @endif
                </div>
                <div class="flex flex-1 flex-col gap-3 p-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-semibold text-gray-900 dark:text-gray-100">{{ $theme->title->resolve() }}</h3>
                            @if ($isActive)<x-dk::badge variant="primary">{{ __('dk::theme.active') }}</x-dk::badge>@endif
                            @if ($theme->rtl)<x-dk::badge>RTL</x-dk::badge>@endif
                        </div>
                        <p class="mt-0.5 text-xs text-gray-500">v{{ $theme->version }}@if ($theme->author) · {{ $theme->author }}@endif</p>
                        @if ($theme->description)<p class="mt-2 text-sm text-gray-600 dark:text-gray-400">{{ $theme->description->resolve() }}</p>@endif
                    </div>

                    @if ($errors !== [])
                        <x-dk::alert variant="danger" :title="__('dk::theme.invalid')">
                            <ul class="list-disc ps-4 text-xs">@foreach ($errors as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </x-dk::alert>
                    @elseif ($warnRtl)
                        <p class="text-xs text-warning-600">{{ __('dk::theme.no_rtl', ['languages' => implode(', ', array_map(\Digitalku\Core\Localization\Locales::native(...), $rtlActive))]) }}</p>
                    @endif

                    @if ($errors === [] && ! $isActive)
                        <div class="mt-auto flex gap-2">
                            <form method="POST" action="{{ route('dk.admin.theme.preview', $theme->name) }}" target="_blank">
                                @csrf
                                <x-dk::button type="submit" variant="outline" size="sm" icon="eye">{{ __('dk::theme.preview.button') }}</x-dk::button>
                            </form>
                            <x-dk::button size="sm" icon="check"
                                @click="dk.confirm({ title: {{ Js::from(__('dk::theme.activate_title', ['theme' => $theme->title->resolve()])) }}, message: {{ Js::from(__('dk::theme.activate_confirm').($warnRtl ? ' '.__('dk::theme.no_rtl', ['languages' => implode(', ', array_map(\Digitalku\Core\Localization\Locales::native(...), $rtlActive))]) : '')) }} }).then(ok => ok && $wire.activate({{ Js::from($theme->name) }}))">
                                {{ __('dk::theme.activate') }}
                            </x-dk::button>
                        </div>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    @foreach ($broken as $folder => $error)
        <x-dk::alert variant="danger" :title="__('dk::theme.broken', ['folder' => $folder])">{{ str_replace(base_path().DIRECTORY_SEPARATOR, "", $error->getMessage()) }}</x-dk::alert>
    @endforeach
</div>

@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.kurikulum.'.$k, $r);
    $total = $semesters->flatten()->sum('sks');
@endphp
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-3" data-help="{{ $t('help.stats') }}">
        <x-dk::stat-card variant="primary" :label="$t('mk_count')" :value="$semesters->flatten()->count()" icon="book-open" />
        <x-dk::stat-card variant="accent" :label="$t('sks_total')" :value="$total" icon="sigma" />
        <x-dk::stat-card variant="info" :label="$t('sks_wajib')" :value="$semesters->flatten()->filter(fn ($mk) => (bool) $mk->pivot->wajib)->sum('sks')" icon="circle-check" />
    </div>

    @if ($canEdit)
        <x-dk::card :title="$t('add_title')" data-help="{{ $t('help.add') }}">
            <form wire:submit="add" class="grid gap-4 md:grid-cols-[1fr_8rem_auto_auto] md:items-end">
                <x-dk::field :label="__('siakad::siakad.matakuliah.title')" for="sia-kmk" :error="$errors->first('mataKuliah')">
                    <select id="sia-kmk" wire:model="mataKuliah" multiple size="4" class="dk-input">
                        @foreach ($available as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                    </select>
                </x-dk::field>
                <x-dk::field :label="$t('semester')" for="sia-ksem" :error="$errors->first('semester')">
                    <input id="sia-ksem" type="number" min="1" max="14" wire:model="semester" class="dk-input">
                </x-dk::field>
                <x-dk::checkbox id="sia-kwajib" wire:model="wajib" :label="$t('wajib')" />
                <x-dk::button type="submit" icon="plus" wire:loading.attr="disabled" wire:target="add">{{ $t('add') }}</x-dk::button>
            </form>
            @if ($available === [])<p class="mt-3 text-sm text-gray-500">{{ $t('no_available') }}</p>@endif
        </x-dk::card>
    @endif

    @forelse ($semesters as $semester => $courses)
        <x-dk::card :title="$t('semester_n', ['n' => $semester])" :padding="false" wire:key="sem-{{ $semester }}" :data-help="$loop->first ? $t('help.semesters') : null">
            <x-slot:actions><x-dk::badge>{{ $courses->sum('sks') }} SKS</x-dk::badge></x-slot:actions>
            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($courses as $mk)
                    <li class="flex flex-wrap items-center gap-3 px-5 py-2.5 text-sm" wire:key="kmk-{{ $mk->id }}">
                        <code class="w-20 shrink-0 font-mono text-xs text-gray-500">{{ $mk->kode }}</code>
                        <span class="min-w-0 flex-1 text-gray-900 dark:text-gray-100">{{ $mk->getTranslation('nama', app()->getLocale()) }}</span>
                        @unless ($mk->pivot->wajib)<x-dk::badge variant="info">{{ $t('pilihan') }}</x-dk::badge>@endunless
                        <span class="w-14 text-end tabular-nums text-gray-600 dark:text-gray-400">{{ $mk->sks }} SKS</span>
                        @if ($canEdit)
                            <select class="dk-input h-8 w-20 py-0 text-xs" aria-label="{{ $t('semester') }}" wire:change="move({{ $mk->id }}, $event.target.value)">
                                @for ($s = 1; $s <= 14; $s++)<option value="{{ $s }}" @selected($s === (int) $semester)>{{ $s }}</option>@endfor
                            </select>
                            <button type="button" class="text-gray-400 hover:text-danger-600" title="{{ $t('remove') }}" aria-label="{{ $t('remove') }}"
                                    @click="dk.confirm({ message: {{ Js::from($t('remove_confirm')) }}, danger: true }).then(ok => ok && $wire.remove({{ $mk->id }}))">
                                <x-dk::icon name="x" class="size-4" />
                            </button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-dk::card>
    @empty
        <x-dk::empty-state icon="list-tree" :title="$t('empty')" :description="$t('empty_help')" />
    @endforelse
</div>

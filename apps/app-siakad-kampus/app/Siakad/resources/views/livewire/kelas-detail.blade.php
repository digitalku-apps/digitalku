@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.kelas.'.$k, $r);
    $j = fn (string $k, array $r = []) => __('siakad::siakad.jadwal.'.$k, $r);
    $pertemuan = $kelas->dosen->sum(fn ($d) => (int) $d->pivot->rencana_pertemuan);
@endphp
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-4" data-help="{{ $t('help.stats') }}">
        <x-dk::stat-card variant="primary" label="SKS" :value="$kelas->mataKuliah?->sks" icon="sigma" />
        <x-dk::stat-card variant="accent" :label="$t('kuota')" :value="$kelas->kuota ?? '—'" icon="users" />
        <x-dk::stat-card variant="info" :label="$t('dosen')" :value="$kelas->dosen->count()" icon="user-round-check" />
        <x-dk::stat-card variant="success" :label="$t('rencana_total')" :value="$pertemuan" icon="calendar-check" />
    </div>

    @if ($clashes !== [])
        <x-dk::alert variant="danger" :title="$j('clash_title')" data-siakad-clashes>
            <ul class="list-disc ps-5">@foreach ($clashes as $c)<li>{{ $c }}</li>@endforeach</ul>
        </x-dk::alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-dk::card :title="$t('dosen')" :padding="false" data-help="{{ $t('help.dosen') }}">
            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($kelas->dosen as $d)
                    <li class="flex items-center gap-3 px-5 py-2.5 text-sm" wire:key="kd-{{ $d->id }}">
                        <span class="min-w-0 flex-1 text-gray-900 dark:text-gray-100">{{ $d->namaLengkap() }}</span>
                        @if ($canEdit)
                            <label class="flex items-center gap-2 text-xs text-gray-500">
                                {{ $t('rencana') }}
                                <input type="number" min="1" max="32" value="{{ $d->pivot->rencana_pertemuan }}" class="dk-input h-8 w-16 py-0 text-xs"
                                       wire:change="updateRencana({{ $d->id }}, $event.target.value)">
                            </label>
                            <button type="button" class="text-gray-400 hover:text-danger-600" title="{{ $t('remove_dosen') }}" aria-label="{{ $t('remove_dosen') }}"
                                    @click="dk.confirm({ message: {{ Js::from($t('remove_dosen_confirm')) }}, danger: true }).then(ok => ok && $wire.removeDosen({{ $d->id }}))">
                                <x-dk::icon name="x" class="size-4" />
                            </button>
                        @else
                            <span class="text-xs text-gray-500">{{ $d->pivot->rencana_pertemuan }}×</span>
                        @endif
                    </li>
                @empty
                    <li class="px-5 py-4 text-sm text-gray-500">{{ $t('no_dosen') }}</li>
                @endforelse
            </ul>
            @if ($canEdit)
                <form wire:submit="addDosen" class="grid gap-3 border-t border-gray-100 p-5 sm:grid-cols-[1fr_6rem_auto] sm:items-end dark:border-gray-800">
                    <x-dk::field :label="$t('dosen')" for="sia-kd" :error="$errors->first('dosenId')">
                        <select id="sia-kd" wire:model="dosenId" class="dk-input">
                            <option value="">{{ __('dk::ui.form.choose') }}</option>
                            @foreach ($dosenOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                        </select>
                    </x-dk::field>
                    <x-dk::field :label="$t('rencana')" for="sia-kr" :error="$errors->first('rencana')">
                        <input id="sia-kr" type="number" min="1" max="32" wire:model="rencana" class="dk-input">
                    </x-dk::field>
                    <x-dk::button type="submit" icon="plus" wire:loading.attr="disabled" wire:target="addDosen">{{ $t('add_dosen') }}</x-dk::button>
                </form>
            @endif
        </x-dk::card>

        <x-dk::card :title="$t('jadwal')" :padding="false" data-help="{{ $t('help.jadwal') }}">
            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($kelas->jadwal as $slot)
                    <li class="flex items-center gap-3 px-5 py-2.5 text-sm" wire:key="kj-{{ $slot->id }}">
                        <span class="min-w-0 flex-1 text-gray-900 tabular-nums dark:text-gray-100">{{ $slot->waktu() }}</span>
                        <span class="text-gray-600 dark:text-gray-400">{{ $slot->ruang ? $slot->ruang->kode.' · '.$slot->ruang->nama : $j('no_room') }}</span>
                        @if ($canEdit)
                            <button type="button" class="text-gray-400 hover:text-danger-600" title="{{ $j('remove') }}" aria-label="{{ $j('remove') }}"
                                    @click="dk.confirm({ message: {{ Js::from($j('remove_confirm')) }}, danger: true }).then(ok => ok && $wire.removeJadwal({{ $slot->id }}))">
                                <x-dk::icon name="x" class="size-4" />
                            </button>
                        @endif
                    </li>
                @empty
                    <li class="px-5 py-4 text-sm text-gray-500">{{ $j('empty') }}</li>
                @endforelse
            </ul>
            @if ($canEdit)
                <form wire:submit="addJadwal" class="grid gap-3 border-t border-gray-100 p-5 sm:grid-cols-2 dark:border-gray-800">
                    <x-dk::field :label="$j('hari')" for="sia-jh" :error="$errors->first('hari')">
                        <select id="sia-jh" wire:model="hari" class="dk-input">
                            @foreach (\App\Siakad\Perkuliahan\Models\Jadwal::HARI as $h)<option value="{{ $h }}">{{ __('siakad::siakad.hari.'.$h) }}</option>@endforeach
                        </select>
                    </x-dk::field>
                    <x-dk::field :label="__('siakad::siakad.ruang.title')" for="sia-jr" :error="$errors->first('ruangId')">
                        <select id="sia-jr" wire:model="ruangId" class="dk-input">
                            <option value="">{{ $j('no_room') }}</option>
                            @foreach ($ruangOptions as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                        </select>
                    </x-dk::field>
                    <x-dk::field :label="$j('mulai')" for="sia-jm" :error="$errors->first('jamMulai')">
                        <input id="sia-jm" type="time" wire:model="jamMulai" class="dk-input" dir="ltr">
                    </x-dk::field>
                    <x-dk::field :label="$j('selesai')" for="sia-js" :error="$errors->first('jamSelesai')">
                        <input id="sia-js" type="time" wire:model="jamSelesai" class="dk-input" dir="ltr">
                    </x-dk::field>
                    <div class="sm:col-span-2 flex justify-end">
                        <x-dk::button type="submit" icon="plus" wire:loading.attr="disabled" wire:target="addJadwal">{{ $j('add') }}</x-dk::button>
                    </div>
                </form>
            @endif
        </x-dk::card>
    </div>
</div>

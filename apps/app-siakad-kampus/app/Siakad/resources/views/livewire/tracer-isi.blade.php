@php
    $t = fn (string $k, array $r = []) => __('siakad::siakad.tracer.'.$k, $r);
    $f = fn (string $k) => __('siakad::siakad.tracer.field.'.$k);
    $opts = fn (array $keys, string $list) => collect($keys)->mapWithKeys(fn ($k) => [$k => $t($list.'.'.$k)])->all();
    $status = $isian['status'] ?? '';
    $berkarya = in_array($status, \App\Siakad\Tracer\Models\Tracer::BERKARYA, true);
@endphp
<div class="space-y-6" data-siakad-tracer-isi>
    @if ($mahasiswa === null)
        <x-dk::alert variant="warning">{{ __('siakad::siakad.krs.not_student') }}</x-dk::alert>
    @elseif ($mahasiswa->status !== 'lulus')
        <x-dk::alert variant="info" data-siakad-tracer-not-alumni>{{ $t('only_alumni') }}</x-dk::alert>
    @else
        @if ($tersimpan)<x-dk::alert variant="success" data-siakad-tracer-saved>{{ $t('thanks') }}</x-dk::alert>@endif
        <x-dk::card :title="$t('section_status')">
            <x-dk::field :label="$f('status')" :error="$errors->first('isian.status')" required>
                <div class="mt-1 grid gap-2 sm:grid-cols-2">
                    @foreach ($opts(\App\Siakad\Tracer\Models\Tracer::STATUS, 'status_list') as $k => $label)
                        <label class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm dark:border-gray-700">
                            <input type="radio" wire:model.live="isian.status" value="{{ $k }}"> {{ $label }}
                        </label>
                    @endforeach
                </div>
            </x-dk::field>
        </x-dk::card>

        @if ($berkarya || $status === 'studi_lanjut')
            <x-dk::card :title="$t($status === 'studi_lanjut' ? 'section_study' : 'section_work')" data-siakad-tracer-work>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-dk::field :label="$f($status === 'studi_lanjut' ? 'kampus' : 'instansi')" for="tr-instansi" :error="$errors->first('isian.instansi')" required>
                        <input id="tr-instansi" wire:model="isian.instansi" class="dk-input" maxlength="150"></x-dk::field>
                    <x-dk::field :label="$f('kota')" for="tr-kota"><input id="tr-kota" wire:model="isian.kota" class="dk-input" maxlength="100"></x-dk::field>
                    @if ($berkarya)
                        <x-dk::field :label="$f('waktu_tunggu')" for="tr-tunggu" :help="$t('waktu_tunggu_help')" :error="$errors->first('isian.waktu_tunggu')" required>
                            <input id="tr-tunggu" type="number" min="0" max="120" wire:model="isian.waktu_tunggu" class="dk-input"></x-dk::field>
                        <x-dk::field :label="$f('jenis_instansi')" for="tr-jenis" :error="$errors->first('isian.jenis_instansi')" required>
                            <select id="tr-jenis" wire:model="isian.jenis_instansi" class="dk-input"><option value="">—</option>
                                @foreach ($opts(\App\Siakad\Tracer\Models\Tracer::JENIS, 'jenis_list') as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></x-dk::field>
                        <x-dk::field :label="$f('tingkat')" for="tr-tingkat">
                            <select id="tr-tingkat" wire:model="isian.tingkat" class="dk-input"><option value="">—</option>
                                @foreach ($opts(\App\Siakad\Tracer\Models\Tracer::TINGKAT, 'tingkat_list') as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></x-dk::field>
                        <x-dk::field :label="$f('jabatan')" for="tr-jabatan"><input id="tr-jabatan" wire:model="isian.jabatan" class="dk-input" maxlength="100"></x-dk::field>
                        <x-dk::field :label="$f('kesesuaian')" for="tr-sesuai" :error="$errors->first('isian.kesesuaian')" required>
                            <select id="tr-sesuai" wire:model="isian.kesesuaian" class="dk-input"><option value="">—</option>
                                @foreach ([5, 4, 3, 2, 1] as $k)<option value="{{ $k }}">{{ $t('kesesuaian_list.'.$k) }}</option>@endforeach</select></x-dk::field>
                        <x-dk::field :label="$f('pendapatan')" for="tr-gaji" :help="$t('pendapatan_help')">
                            <select id="tr-gaji" wire:model="isian.pendapatan" class="dk-input"><option value="">—</option>
                                @foreach ($opts(\App\Siakad\Tracer\Models\Tracer::PENDAPATAN, 'pendapatan_list') as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></x-dk::field>
                    @endif
                </div>
            </x-dk::card>
        @endif

        <x-dk::card :title="$t('section_contact')">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-dk::field :label="$f('email')" for="tr-email" :error="$errors->first('isian.email')"><input id="tr-email" type="email" wire:model="isian.email" class="dk-input"></x-dk::field>
                <x-dk::field :label="$f('telepon')" for="tr-telp" :error="$errors->first('isian.telepon')"><input id="tr-telp" type="tel" wire:model="isian.telepon" class="dk-input"></x-dk::field>
                <x-dk::field :label="$f('saran')" for="tr-saran" class="sm:col-span-2" :help="$t('saran_help')"><textarea id="tr-saran" rows="3" wire:model="isian.saran" class="dk-input" maxlength="2000"></textarea></x-dk::field>
            </div>
            <div class="mt-4 flex justify-end"><x-dk::button icon="send" wire:click="simpan" data-siakad-tracer-submit>{{ $t($tersimpan ? 'update' : 'submit') }}</x-dk::button></div>
        </x-dk::card>
    @endif
</div>

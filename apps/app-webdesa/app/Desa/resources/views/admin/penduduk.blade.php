{{-- Resident detail (spec 50 §9). $penduduk; personal numbers are masked until revealed (audited). --}}
@php($t = fn (string $k) => __("desa::desa.penduduk.{$k}"))
<x-dk::layouts.admin :title="$penduduk->nama" :description="$t('detail_description')"
                     :breadcrumbs="[__('desa::desa.menu.group_layanan') => null, $t('title') => route('dk.desa.admin.penduduk'), $penduduk->nama => null]">
    <x-slot:actions>
        <x-dk::button variant="outline" icon="arrow-left" :href="route('dk.desa.admin.penduduk')">{{ $t('kembali') }}</x-dk::button>
    </x-slot:actions>

    <div class="grid gap-4 lg:grid-cols-3" data-penduduk-detail="{{ $penduduk->id }}">
        <x-dk::card :title="$t('data_diri')" class="lg:col-span-2" data-help="{{ $t('help.detail') }}">
            <div class="mb-4">@livewire('desa-penduduk-nik', ['pendudukId' => $penduduk->id])</div>
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                @foreach ([
                    'jenis_kelamin' => \App\Desa\Penduduk\Models\Penduduk::label('jenis_kelamin', $penduduk->jenis_kelamin),
                    'ttl' => trim(($penduduk->tempat_lahir ? $penduduk->tempat_lahir.', ' : '').\App\Desa\Situs\Situs::tanggal($penduduk->tanggal_lahir)),
                    'umur' => __('desa::desa.penduduk.tahun_umur', ['n' => $penduduk->umur()]),
                    'wilayah' => $penduduk->wilayah?->path() ?? '–',
                    'alamat' => $penduduk->alamat ?? '–',
                    'agama' => \App\Desa\Penduduk\Models\Penduduk::label('agama', $penduduk->agama),
                    'pendidikan' => \App\Desa\Penduduk\Models\Penduduk::label('pendidikan', $penduduk->pendidikan),
                    'pekerjaan' => \App\Desa\Penduduk\Models\Penduduk::label('pekerjaan', $penduduk->pekerjaan),
                    'status_perkawinan' => \App\Desa\Penduduk\Models\Penduduk::label('status_perkawinan', $penduduk->status_perkawinan),
                    'status' => \App\Desa\Penduduk\Models\Penduduk::label('status', $penduduk->status),
                ] as $k => $v)
                    <div><dt class="text-xs text-gray-500">{{ $t($k) }}</dt><dd class="text-gray-900 dark:text-gray-100">{{ $v }}</dd></div>
                @endforeach
            </dl>
        </x-dk::card>
        <x-dk::card :title="$t('keluarga')" data-penduduk-keluarga>
            @forelse ($keluarga as $k)
                <a href="{{ route('dk.desa.admin.penduduk.show', $k->id) }}" class="block py-1 text-sm hover:underline">{{ $k->nama }}
                    <span class="text-gray-500">· {{ __('desa::desa.penduduk.tahun_umur', ['n' => $k->umur()]) }}</span></a>
            @empty
                <p class="text-sm text-gray-500">{{ $t('keluarga_kosong') }}</p>
            @endforelse
        </x-dk::card>
    </div>
</x-dk::layouts.admin>

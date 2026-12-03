@php $t = fn (string $k, array $r = []) => __('siakad::siakad.pengumuman.'.$k, $r); @endphp
<x-dk::layouts.admin :title="$t('read_title')" :description="$t('read_description')"
                     :breadcrumbs="[$t('read_title') => null]">
    @if ($pengumuman->isEmpty())
        <x-dk::empty-state icon="megaphone" :title="$t('read_empty')" />
    @else
        <div class="space-y-4" data-siakad-announcements data-help="{{ $t('help.read') }}">
            @foreach ($pengumuman as $p)
                <x-dk::card id="p-{{ $p->id }}" class="scroll-mt-20" wire:key="pg-{{ $p->id }}">
                    <h2 class="font-semibold text-gray-900 dark:text-gray-100">{{ $p->judul }}</h2>
                    <p class="mt-1 text-xs text-gray-500">{{ $p->terbit_at->translatedFormat('j F Y H:i') }} · {{ $p->sasaran() }}</p>
                    @if ($p->gambarUrl())
                        <img src="{{ $p->gambarUrl() }}" alt="" loading="lazy" class="mt-3 max-h-96 max-w-full rounded-lg" data-siakad-announcement-image>
                    @endif
                    <div class="mt-3 text-sm whitespace-pre-line text-gray-700 dark:text-gray-300">{{ $p->isi }}</div>
                    @if ($p->punyaLampiran())
                        <a href="{{ route('situs.pengumuman.lampiran', $p->id) }}" class="mt-3 inline-flex items-center gap-1.5 text-sm font-medium text-primary-600 hover:text-primary-700 dark:text-primary-400" data-siakad-attachment>
                            <x-dk::icon name="paperclip" class="size-4" /> {{ $p->namaLampiran() }}
                        </a>
                    @endif
                </x-dk::card>
            @endforeach
            {{ $pengumuman->links() }}
        </div>
    @endif
</x-dk::layouts.admin>

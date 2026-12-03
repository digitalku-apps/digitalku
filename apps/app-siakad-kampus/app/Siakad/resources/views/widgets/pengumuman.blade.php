@php
    $items = app(\App\Siakad\Pengumuman\Penerima::class)->untuk(auth()->user())->limit(5)->get();
    $t = fn (string $k, array $r = []) => __('siakad::siakad.pengumuman.'.$k, $r);
@endphp
<x-dk::card :title="$t('widget_title')" :padding="false" data-siakad-widget="pengumuman">
    <x-slot:actions><a href="{{ route('dk.siakad.admin.pengumuman.baca') }}" wire:navigate class="text-sm font-medium text-primary-600 hover:underline">{{ $t('see_all') }}</a></x-slot:actions>
    <ul class="divide-y divide-gray-100 dark:divide-gray-800">
        @forelse ($items as $p)
            <li class="px-5 py-3">
                <a href="{{ route('dk.siakad.admin.pengumuman.baca') }}#p-{{ $p->id }}" wire:navigate class="block">
                    <p class="text-sm font-medium text-gray-900 hover:text-primary-600 dark:text-gray-100">{{ $p->judul }}</p>
                    <p class="mt-0.5 line-clamp-2 text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($p->isi, 160) }}</p>
                    <p class="mt-1 text-xs text-gray-400">{{ $p->terbit_at->diffForHumans() }}</p>
                </a>
            </li>
        @empty
            <li class="px-5 py-4 text-sm text-gray-500">{{ $t('read_empty') }}</li>
        @endforelse
    </ul>
</x-dk::card>

@php $t = fn (string $k, array $r = []) => __('siakad::siakad.nilai.'.$k, $r); @endphp
<x-dk::card :padding="false">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-xs text-gray-500 uppercase dark:bg-gray-800/50">
                <tr>
                    <th class="px-4 py-2 text-start">{{ __('siakad::siakad.matakuliah.kode') }}</th>
                    <th class="px-4 py-2 text-start">{{ __('siakad::siakad.matakuliah.title') }}</th>
                    <th class="px-4 py-2 text-end">SKS</th>
                    <th class="px-4 py-2 text-center">{{ $t('letter') }}</th>
                    <th class="px-4 py-2 text-end">{{ $t('weight_point') }}</th>
                    <th class="px-4 py-2 text-end">{{ $t('quality') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($courses as $c)
                    <tr>
                        <td class="px-4 py-2 font-mono text-xs">{{ $c->kode }}</td>
                        <td class="px-4 py-2">{{ $c->nama }}</td>
                        <td class="px-4 py-2 text-end tabular-nums">{{ $c->sks }}</td>
                        @if ($c->published)
                            <td class="px-4 py-2 text-center font-semibold">{{ $c->huruf }}</td>
                            <td class="px-4 py-2 text-end tabular-nums">{{ number_format($c->bobot, 2) }}</td>
                            <td class="px-4 py-2 text-end tabular-nums">{{ number_format($c->bobot * $c->sks, 2) }}</td>
                        @else
                            <td colspan="3" class="px-4 py-2 text-center text-xs text-gray-500">{{ $t('not_published') }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-dk::card>

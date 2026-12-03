@php $t = fn (string $k, array $r = []) => __('siakad::siakad.edom.'.$k, $r); @endphp
<div class="space-y-6">
    <x-dk::card>
        <div class="flex flex-wrap items-end gap-3" data-help="{{ $t('help.semester') }}">
            <x-dk::field :label="__('siakad::siakad.semester.title')" for="sia-edom-sem">
                <select id="sia-edom-sem" wire:model.live="semester" class="dk-input">
                    @foreach ($semesters as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach
                </select>
            </x-dk::field>
            <p class="text-sm text-gray-500">{{ $t('min_note', ['n' => $minimal]) }}</p>
        </div>
    </x-dk::card>

    @if ($rows->isEmpty())
        <x-dk::empty-state icon="chart-column" :title="$t('no_results')" />
    @else
        @php $cukup = $rows->where('cukup', true); @endphp
        <div class="grid gap-4 sm:grid-cols-3">
            <x-dk::stat-card variant="primary" :label="$t('pairs')" :value="$rows->count()" icon="users" />
            <x-dk::stat-card variant="accent" :label="$t('respondents')" :value="$rows->sum('responden')" icon="clipboard-check" />
            <x-dk::stat-card variant="success" :label="$t('average')" :value="$cukup->isNotEmpty() ? number_format((float) $cukup->avg('rata'), 2) : '—'" icon="star" />
        </div>
        <x-dk::card :padding="false">
            <div class="overflow-x-auto">
                <table class="w-full text-sm" data-siakad-edom-hasil data-help="{{ $t('help.results') }}">
                    <thead class="bg-gray-50 text-xs text-gray-500 uppercase dark:bg-gray-800/50">
                        <tr>
                            @if ($staff)<th class="px-4 py-2 text-start">{{ __('siakad::siakad.dosen.title') }}</th>@endif
                            <th class="px-4 py-2 text-start">{{ __('siakad::siakad.kelas.title') }}</th>
                            <th class="px-4 py-2 text-end">{{ $t('respondents') }}</th>
                            <th class="px-4 py-2 text-end">{{ $t('average') }}</th>
                            <th class="px-4 py-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($rows as $r)
                            @php $key = $r->kelas_id.'-'.$r->dosen_id; @endphp
                            <tr wire:key="eh-{{ $key }}">
                                @if ($staff)<td class="px-4 py-2 font-medium text-gray-900 dark:text-gray-100">{{ $r->dosen }}</td>@endif
                                <td class="px-4 py-2">{{ $r->mata_kuliah }} <span class="text-gray-500">· {{ $r->kelas }}</span></td>
                                <td class="px-4 py-2 text-end tabular-nums">{{ $r->responden }} / {{ $r->peserta }}</td>
                                <td class="px-4 py-2 text-end tabular-nums">
                                    @if ($r->cukup)<span class="font-semibold">{{ number_format((float) $r->rata, 2) }}</span>@else<span class="text-gray-400" title="{{ $t('too_few') }}">—</span>@endif
                                </td>
                                <td class="px-4 py-2 text-end">
                                    @if ($r->cukup)<x-dk::button size="sm" variant="ghost" :icon="$buka === $key ? 'chevron-up' : 'chevron-down'" wire:click="toggle('{{ $key }}')">{{ $t('detail') }}</x-dk::button>@endif
                                </td>
                            </tr>
                            @if ($buka === $key && $r->cukup)
                                <tr wire:key="ehd-{{ $key }}" class="bg-gray-50/60 dark:bg-gray-800/30">
                                    <td colspan="{{ $staff ? 5 : 4 }}" class="px-4 py-4">
                                        <div class="grid gap-6 lg:grid-cols-2">
                                            <ol class="space-y-2" data-siakad-edom-detail>
                                                @foreach ($r->per_pertanyaan as $qid => $avg)
                                                    <li class="flex items-center gap-3">
                                                        <span class="flex-1 text-gray-700 dark:text-gray-300">{{ $pertanyaan->get($qid)?->getTranslation('teks', app()->getLocale()) ?? '#'.$qid }}</span>
                                                        <span class="h-2 w-24 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700"><span class="block h-full bg-primary-600" style="inline-size: {{ $avg / 5 * 100 }}%"></span></span>
                                                        <span class="w-10 text-end font-semibold tabular-nums">{{ number_format($avg, 2) }}</span>
                                                    </li>
                                                @endforeach
                                            </ol>
                                            <div>
                                                <h3 class="mb-2 text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $t('saran') }}</h3>
                                                @forelse ($r->saran as $s)
                                                    <blockquote class="mb-2 rounded-lg border-s-4 border-primary-500 bg-white px-3 py-2 text-gray-700 dark:bg-gray-900 dark:text-gray-300">{{ $s }}</blockquote>
                                                @empty
                                                    <p class="text-gray-500">{{ $t('no_saran') }}</p>
                                                @endforelse
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-dk::card>
    @endif
</div>

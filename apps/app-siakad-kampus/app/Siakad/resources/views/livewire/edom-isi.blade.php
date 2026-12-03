@php $t = fn (string $k, array $r = []) => __('siakad::siakad.edom.'.$k, $r); @endphp
<div class="space-y-6">
    @if (! $aktif)
        <x-dk::empty-state icon="clipboard-x" :title="$t('closed')" :description="$t('closed_help')" />
    @elseif ($mahasiswa === null || $semester === null)
        <x-dk::empty-state icon="user-round-x" :title="$t('no_student')" />
    @elseif ($tugas->isEmpty())
        <x-dk::empty-state icon="clipboard-list" :title="$t('nothing')" :description="$t('nothing_help')" />
    @else
        @php $sisa = $tugas->where('sudah', false)->count(); @endphp
        <div class="grid gap-4 sm:grid-cols-3">
            <x-dk::stat-card variant="primary" :label="$t('total')" :value="$tugas->count()" icon="clipboard-list" />
            <x-dk::stat-card variant="success" :label="$t('done')" :value="$tugas->count() - $sisa" icon="clipboard-check" />
            <x-dk::stat-card :variant="$sisa > 0 ? 'warning' : 'info'" :label="$t('left')" :value="$sisa" icon="clock" />
        </div>
        <x-dk::alert variant="info" icon="shield-check">{{ $t('anonymous_note') }}</x-dk::alert>

        <x-dk::card :padding="false">
            <ul class="divide-y divide-gray-100 dark:divide-gray-800" data-siakad-edom-list data-help="{{ $t('help.list') }}">
                @foreach ($tugas as $row)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3" wire:key="edom-{{ $row->kelas_id }}-{{ $row->dosen_id }}">
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ $row->mata_kuliah }} <span class="text-gray-500">· {{ $row->kelas }}</span></p>
                            <p class="text-sm text-gray-500">{{ $row->dosen }}</p>
                        </div>
                        @if ($row->sudah)
                            <x-dk::badge variant="success">✓ {{ $t('filled') }}</x-dk::badge>
                        @else
                            <x-dk::button size="sm" icon="pencil-line" wire:click="buka('{{ $row->kelas_id }}-{{ $row->dosen_id }}')" data-siakad-edom-open>{{ $t('fill') }}</x-dk::button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-dk::card>

        @if ($terpilih)
            <x-dk::card :title="$terpilih->dosen" :description="$terpilih->mata_kuliah.' · '.$terpilih->kelas" data-siakad-edom-form class="scroll-mt-20"
                        wire:key="form-{{ $pilih }}" x-data x-init="$el.scrollIntoView({ behavior: 'smooth', block: 'start' })">
                <form wire:submit="kirim" class="space-y-5">
                    <p class="text-sm text-gray-500">{{ $t('scale_help') }}</p>
                    @foreach ($pertanyaan as $i => $q)
                        <fieldset class="space-y-2" wire:key="q-{{ $q->id }}">
                            <legend class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $i + 1 }}. {{ $q->getTranslation('teks', app()->getLocale()) }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach (\App\Siakad\Edom\Edom::SKALA as $v)
                                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-gray-300 px-3 py-1.5 text-sm has-checked:border-primary-600 has-checked:bg-primary-600 has-checked:text-white dark:border-gray-700">
                                        <input type="radio" class="sr-only" name="q{{ $q->id }}" value="{{ $v }}" wire:model="jawaban.{{ $q->id }}">
                                        <span class="font-semibold">{{ $v }}</span><span class="hidden sm:inline">{{ $t('scale.'.$v) }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('jawaban.'.$q->id)<p class="text-sm text-danger-600">{{ $message }}</p>@enderror
                        </fieldset>
                    @endforeach
                    <x-dk::field :label="$t('saran')" for="sia-edom-saran" :help="$t('saran_help')">
                        <textarea id="sia-edom-saran" wire:model="saran" rows="3" maxlength="2000" class="dk-input"></textarea>
                    </x-dk::field>
                    @error('jawaban')<x-dk::alert variant="danger">{{ $message }}</x-dk::alert>@enderror
                    <div class="flex justify-end gap-2">
                        <x-dk::button variant="ghost" type="button" wire:click="tutup">{{ __('dk::ui.cancel') }}</x-dk::button>
                        <x-dk::button type="submit" icon="send" data-siakad-edom-submit>{{ $t('submit') }}</x-dk::button>
                    </div>
                </form>
            </x-dk::card>
        @endif
    @endif
</div>

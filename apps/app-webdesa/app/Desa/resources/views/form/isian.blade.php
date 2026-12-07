{{-- Extra fields of a letter type: rows {kunci, label, tipe, wajib}; {kunci} becomes a template placeholder. --}}
<div x-data="{
        rows: $wire.entangle({{ Js::from($path) }}),
        add() { this.rows = [...(this.rows || []), { kunci: '', label: '', tipe: 'text', wajib: false }] },
        remove(i) { this.rows = this.rows.filter((_, n) => n !== i) },
        move(i, d) { const a = [...this.rows]; const j = i + d; if (j < 0 || j >= a.length) return; [a[i], a[j]] = [a[j], a[i]]; this.rows = a },
     }" class="space-y-2" data-desa-isian>
    <label class="block text-sm font-medium">{{ $field->getLabel() }}</label>
    @if ($field->getHelp())<p class="text-xs text-gray-500">{{ $field->getHelp() }}</p>@endif
    @if ($error)<p class="text-xs text-danger-600">{{ $error }}</p>@endif
    <template x-for="(row, i) in (rows || [])" :key="i">
        <div class="grid grid-cols-12 items-center gap-2 rounded-lg border border-gray-200 p-2 dark:border-gray-800">
            <input type="text" x-model="row.label" maxlength="100" placeholder="{{ __('desa::desa.surat-jenis.isian_label') }}" class="col-span-12 rounded-md border-gray-300 text-sm sm:col-span-4 dark:border-gray-700 dark:bg-gray-900">
            <input type="text" x-model="row.kunci" maxlength="40" placeholder="{{ __('desa::desa.surat-jenis.isian_kunci') }}" class="col-span-6 rounded-md border-gray-300 font-mono text-sm sm:col-span-3 dark:border-gray-700 dark:bg-gray-900">
            <select x-model="row.tipe" class="col-span-6 rounded-md border-gray-300 text-sm sm:col-span-2 dark:border-gray-700 dark:bg-gray-900">
                @foreach (\App\Desa\Surat\Models\JenisSurat::TIPE_ISIAN as $tipe)<option value="{{ $tipe }}">{{ __('desa::desa.surat-jenis.tipe_'.$tipe) }}</option>@endforeach
            </select>
            <label class="col-span-6 flex items-center gap-1 text-xs sm:col-span-2"><input type="checkbox" x-model="row.wajib" class="rounded"> {{ __('desa::desa.surat-jenis.isian_wajib') }}</label>
            <div class="col-span-6 flex justify-end gap-1 sm:col-span-1">
                <button type="button" class="rounded p-1 text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800" @click="move(i, -1)" aria-label="{{ __('desa::desa.galeri.geser_naik') }}"><x-dk::icon name="arrow-up" class="size-4" /></button>
                <button type="button" class="rounded p-1 text-danger-600 hover:bg-danger-50" @click="remove(i)" aria-label="{{ __('desa::desa.delete') }}"><x-dk::icon name="trash-2" class="size-4" /></button>
            </div>
        </div>
    </template>
    <x-dk::button type="button" size="sm" variant="outline" icon="plus" @click="add()">{{ __('desa::desa.surat-jenis.isian_tambah') }}</x-dk::button>
</div>

{{-- Import residents from Excel (import wizard of module-import-export). --}}
@if (Route::has('dk.import-export.admin.import') && app(\Digitalku\Modules\ImportExport\Import\ImporterRegistry::class)->get('desa.penduduk') && auth()->user()?->can('import-export.imports.create'))
    <x-dk::button variant="outline" icon="file-spreadsheet" :href="route('dk.import-export.admin.import', 'desa.penduduk')" data-help="{{ __('desa::desa.penduduk.help.impor') }}" data-penduduk-impor>{{ __('desa::desa.penduduk.impor') }}</x-dk::button>
@endif

{{-- Import APBDes lines from Excel (import wizard of module-import-export). --}}
@if (Route::has('dk.import-export.admin.import') && app(\Digitalku\Modules\ImportExport\Import\ImporterRegistry::class)->get('desa.apbdes') && auth()->user()?->can('import-export.imports.create'))
    <x-dk::button variant="outline" icon="file-spreadsheet" :href="route('dk.import-export.admin.import', 'desa.apbdes')" data-help="{{ __('desa::desa.apbdes.help.impor') }}" data-apbdes-impor>{{ __('desa::desa.apbdes.impor') }}</x-dk::button>
@endif

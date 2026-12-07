<?php

declare(strict_types=1);

namespace App\Desa\Transparansi\Livewire;

use App\Desa\Support\MasterForm;
use App\Desa\Support\Slug;
use App\Desa\Transparansi\Models\Dokumen;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class DokumenForm extends MasterForm
{
    protected function model(): string
    {
        return Dokumen::class;
    }

    protected function permission(): string
    {
        return 'desa.dokumen';
    }

    protected function drawerName(): string
    {
        return 'desa-dokumen-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.dokumen.create' : 'desa::desa.dokumen.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.dokumen.'.$k);

        return [
            Field::text('judul')->label($t('judul'))->required()->rules(['max:200']),
            Grid::make(2, [
                Field::select('kategori')->label($t('kategori'))->required()->default('perdes')->options(Dokumen::kategoriOptions()),
                Field::text('nomor')->label($t('nomor'))->rules(['nullable', 'max:100']),
                Field::number('tahun')->label($t('tahun'))->default((int) now()->format('Y'))->rules(['nullable', 'integer', 'min:1945', 'max:2100']),
                Field::date('tanggal_terbit')->label($t('tanggal_terbit'))->rules(['nullable']),
            ]),
            Field::textarea('deskripsi')->label($t('deskripsi'))->rows(3)->rules(['nullable', 'max:2000']),
            Field::file('berkas')->label($t('berkas'))->help($t('berkas_help'))->required()->disk(Dokumen::DISK, 'desa/dokumen')
                ->accept(['pdf'])->maxSize(20480),
            Grid::make(2, [
                Field::text('slug')->label($t('slug'))->help(__('desa::desa.slug_help'))->unique('desa_dokumen')->rules(['nullable', 'max:220', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
                Field::toggle('aktif')->label(__('desa::desa.aktif'))->default(true),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Dokumen::class, (string) ($data['judul'] ?? ''), $record->getKey(), 'dokumen', 200);
        }
        parent::fillRecord($record, $data);
    }
}

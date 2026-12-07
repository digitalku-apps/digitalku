<?php

declare(strict_types=1);

namespace App\Desa\Potensi\Livewire;

use App\Desa\Potensi\Models\KategoriPotensi;
use App\Desa\Potensi\Models\Potensi;
use App\Desa\Support\Galeri;
use App\Desa\Support\MasterForm;
use App\Desa\Support\Media;
use App\Desa\Support\Slug;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class PotensiForm extends MasterForm
{
    protected function model(): string
    {
        return Potensi::class;
    }

    protected function permission(): string
    {
        return 'desa.potensi';
    }

    protected function drawerName(): string
    {
        return 'desa-potensi-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.potensi.create' : 'desa::desa.potensi.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.potensi.'.$k);

        return [
            Field::text('judul')->label($t('judul'))->required()->rules(['max:200']),
            Grid::make(2, [
                Field::select('kategori_id')->label($t('kategori'))->options(fn () => KategoriPotensi::options())->rules(['nullable', 'integer', 'exists:desa_potensi_kategori,id']),
                Field::text('slug')->label($t('slug'))->help(__('desa::desa.slug_help'))->unique('desa_potensi')->rules(['nullable', 'max:220', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
            ]),
            Field::textarea('ringkasan')->label($t('ringkasan'))->rows(2)->rules(['nullable', 'max:300']),
            Field::editor('isi')->label($t('isi')),
            Field::image('gambar')->label($t('gambar'))->disk(Potensi::DISK, 'desa/potensi')->maxSize(3072)->mediaPicker(),
            (new Field('galeri', 'galeri'))->label($t('galeri'))->help($t('galeri_help'))->component('desa::form.galeri')->rules(['nullable', 'array', 'max:100']),
            Grid::make(2, [
                Field::text('lokasi')->label($t('lokasi'))->rules(['nullable', 'max:255']),
                Field::url('peta_url')->label($t('peta_url'))->help($t('peta_url_help')),
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
                Field::toggle('aktif')->label(__('desa::desa.aktif'))->default(true),
            ]),
        ];
    }

    protected function load(string|int $id): array
    {
        $values = parent::load($id);
        $values['galeri'] = Galeri::tampil(Potensi::query()->findOrFail($id)->galeri, Potensi::DISK);

        return $values;
    }

    protected function fillRecord(Model $record, array $data): void
    {
        /** @var Potensi $record */
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Potensi::class, (string) ($data['judul'] ?? ''), $record->getKey(), 'potensi', 200);
        }
        if (array_key_exists('galeri', $data)) {
            $data['galeri'] = Galeri::bersihkan($data['galeri'], Potensi::DISK);
            Galeri::hapusYangDibuang($record->galeri, $data['galeri'], Potensi::DISK);
        }
        if (array_key_exists('gambar', $data) && $record->getOriginal('gambar') !== $data['gambar']) {
            Media::delete($record->getOriginal('gambar'), Potensi::DISK);
        }
        parent::fillRecord($record, $data);
    }
}

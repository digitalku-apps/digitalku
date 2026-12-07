<?php

declare(strict_types=1);

namespace App\Desa\Galeri\Livewire;

use App\Desa\Galeri\Models\Album;
use App\Desa\Support\Galeri;
use App\Desa\Support\MasterForm;
use App\Desa\Support\Slug;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class AlbumForm extends MasterForm
{
    protected function model(): string
    {
        return Album::class;
    }

    protected function permission(): string
    {
        return 'desa.galeri';
    }

    protected function drawerName(): string
    {
        return 'desa-album-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.album.create' : 'desa::desa.album.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.album.'.$k);

        return [
            Field::text('judul')->label($t('judul'))->required()->rules(['max:200']),
            Grid::make(2, [
                Field::date('tanggal')->label($t('tanggal'))->rules(['nullable']),
                Field::text('slug')->label($t('slug'))->help(__('desa::desa.slug_help'))->unique('desa_album')->rules(['nullable', 'max:220', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
            ]),
            Field::textarea('deskripsi')->label($t('deskripsi'))->rows(3)->rules(['nullable', 'max:2000']),
            (new Field('foto', 'galeri'))->label($t('foto'))->help($t('foto_help'))->component('desa::form.galeri')->rules(['nullable', 'array', 'max:100']),
            Field::toggle('aktif')->label(__('desa::desa.aktif'))->default(true),
        ];
    }

    protected function load(string|int $id): array
    {
        $values = parent::load($id);
        $values['foto'] = Galeri::tampil(Album::query()->findOrFail($id)->foto, Album::DISK);

        return $values;
    }

    protected function fillRecord(Model $record, array $data): void
    {
        /** @var Album $record */
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Album::class, (string) ($data['judul'] ?? ''), $record->getKey(), 'album', 200);
        }
        if (array_key_exists('foto', $data)) {
            $data['foto'] = Galeri::bersihkan($data['foto'], Album::DISK);
            Galeri::hapusYangDibuang($record->foto, $data['foto'], Album::DISK);
        }
        parent::fillRecord($record, $data);
    }
}

<?php

declare(strict_types=1);

namespace App\Desa\Pemerintahan\Livewire;

use App\Desa\Pemerintahan\Models\Perangkat;
use App\Desa\Support\MasterForm;
use App\Desa\Support\Media;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PerangkatForm extends MasterForm
{
    protected function model(): string
    {
        return Perangkat::class;
    }

    protected function permission(): string
    {
        return 'desa.perangkat';
    }

    protected function drawerName(): string
    {
        return 'desa-perangkat-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.perangkat.create' : 'desa::desa.perangkat.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.perangkat.'.$k);

        return [
            Field::text('nama')->label($t('nama'))->help($t('nama_help'))->required()->rules(['max:150']),
            Field::text('jabatan')->label($t('jabatan'))->help($t('jabatan_help'))->required()->rules(['max:100']),
            Field::image('foto')->label($t('foto'))->disk(Perangkat::DISK, 'desa/perangkat')->maxSize(2048)->mediaPicker(),
            Grid::make(2, [
                Field::text('nip')->label($t('nip'))->rules(['nullable', 'max:30', 'regex:/^[0-9 .\-]+$/']),
                Field::text('pendidikan')->label($t('pendidikan'))->rules(['nullable', 'max:50']),
                Field::date('mulai_jabatan')->label($t('mulai_jabatan'))->rules(['nullable']),
                Field::date('selesai_jabatan')->label($t('selesai_jabatan'))->rules(['nullable', 'after_or_equal:data.mulai_jabatan']),
            ]),
            Field::toggle('kepala_desa')->label($t('kepala_desa'))->help($t('kepala_desa_help'))->default(false),
            Field::file('tanda_tangan')->label($t('tanda_tangan'))->help($t('tanda_tangan_help'))->disk(Perangkat::DISK_PRIVAT, 'desa/ttd')->accept(['png', 'jpg', 'jpeg'])->maxSize(1024),
            Grid::make(2, [
                Field::number('urutan')->label($t('urutan'))->help($t('urutan_help'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
                Field::toggle('aktif')->label(__('desa::desa.aktif'))->default(true),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (array_key_exists('foto', $data) && $record->getOriginal('foto') !== $data['foto']) {
            Media::delete($record->getOriginal('foto'), Perangkat::DISK);
        }
        if (array_key_exists('tanda_tangan', $data) && filled($lama = $record->getOriginal('tanda_tangan')) && $lama !== $data['tanda_tangan']) {
            Storage::disk(Perangkat::DISK_PRIVAT)->delete((string) $lama);
        }
        parent::fillRecord($record, $data);
    }
}

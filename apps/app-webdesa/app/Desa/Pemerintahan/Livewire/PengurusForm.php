<?php

declare(strict_types=1);

namespace App\Desa\Pemerintahan\Livewire;

use App\Desa\Pemerintahan\Models\Lembaga;
use App\Desa\Pemerintahan\Models\Pengurus;
use App\Desa\Support\MasterForm;
use App\Desa\Support\Media;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class PengurusForm extends MasterForm
{
    protected function model(): string
    {
        return Pengurus::class;
    }

    protected function permission(): string
    {
        return 'desa.lembaga';
    }

    protected function drawerName(): string
    {
        return 'desa-pengurus-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.pengurus.create' : 'desa::desa.pengurus.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.pengurus.'.$k);

        return [
            Field::select('lembaga_id')->label($t('lembaga'))->required()->options(fn () => Lembaga::options())->rules(['integer', 'exists:desa_lembaga,id']),
            Field::text('nama')->label($t('nama'))->required()->rules(['max:150']),
            Grid::make(2, [
                Field::text('jabatan')->label($t('jabatan'))->required()->rules(['max:100']),
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
            ]),
            Field::image('foto')->label($t('foto'))->disk(Pengurus::DISK, 'desa/lembaga')->maxSize(2048)->mediaPicker(),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (array_key_exists('foto', $data) && $record->getOriginal('foto') !== $data['foto']) {
            Media::delete($record->getOriginal('foto'), Pengurus::DISK);
        }
        parent::fillRecord($record, $data);
    }
}

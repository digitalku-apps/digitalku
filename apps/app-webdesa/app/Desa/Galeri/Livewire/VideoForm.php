<?php

declare(strict_types=1);

namespace App\Desa\Galeri\Livewire;

use App\Desa\Galeri\Models\Video;
use App\Desa\Support\Galeri;
use App\Desa\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class VideoForm extends MasterForm
{
    protected function model(): string
    {
        return Video::class;
    }

    protected function permission(): string
    {
        return 'desa.galeri';
    }

    protected function drawerName(): string
    {
        return 'desa-video-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.video.create' : 'desa::desa.video.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.video.'.$k);

        return [
            Field::text('judul')->label($t('judul'))->required()->rules(['max:200']),
            Field::url('url')->label($t('url'))->help($t('url_help'))->required(),
            Grid::make(2, [
                Field::date('tanggal')->label($t('tanggal'))->rules(['nullable']),
                Field::toggle('aktif')->label(__('desa::desa.aktif'))->default(true),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (Galeri::embed((string) ($data['url'] ?? '')) === null) {
            throw ValidationException::withMessages(['data.url' => __('desa::desa.video.url_salah')]);
        }
        parent::fillRecord($record, $data);
    }
}

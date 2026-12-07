<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Livewire;

use App\Desa\Kabar\Models\Pengumuman;
use App\Desa\Support\MasterForm;
use App\Desa\Support\Media;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

class PengumumanForm extends MasterForm
{
    protected function model(): string
    {
        return Pengumuman::class;
    }

    protected function permission(): string
    {
        return 'desa.pengumuman';
    }

    protected function drawerName(): string
    {
        return 'desa-pengumuman-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.pengumuman.create' : 'desa::desa.pengumuman.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.pengumuman.'.$k);

        return [
            Field::text('judul')->label($t('judul'))->required()->rules(['max:200']),
            Field::editor('isi')->label($t('isi')),
            Grid::make(2, [
                Field::date('mulai')->label($t('mulai'))->required()->default(now(Pengumuman::zona())->toDateString()),
                Field::date('selesai')->label($t('selesai'))->help($t('selesai_help'))->rules(['nullable', 'after_or_equal:data.mulai']),
            ]),
            Field::toggle('disematkan')->label($t('disematkan'))->help($t('disematkan_help'))->default(false),
            Field::file('lampiran')->label($t('lampiran'))->help($t('lampiran_help'))->disk(Pengumuman::DISK, 'desa/pengumuman')
                ->accept(['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'])->maxSize(5120),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (array_key_exists('lampiran', $data) && $record->getOriginal('lampiran') !== $data['lampiran']) {
            Media::delete($record->getOriginal('lampiran'), Pengumuman::DISK);
        }
        parent::fillRecord($record, $data);
    }
}

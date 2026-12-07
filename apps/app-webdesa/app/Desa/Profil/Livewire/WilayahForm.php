<?php

declare(strict_types=1);

namespace App\Desa\Profil\Livewire;

use App\Desa\Profil\Models\Wilayah;
use App\Desa\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class WilayahForm extends MasterForm
{
    protected function model(): string
    {
        return Wilayah::class;
    }

    protected function permission(): string
    {
        return 'desa.wilayah';
    }

    protected function drawerName(): string
    {
        return 'desa-wilayah-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.wilayah.create' : 'desa::desa.wilayah.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.wilayah.'.$k);
        $tingkat = collect(array_keys(Wilayah::INDUK))->mapWithKeys(fn ($v) => [$v => $t('tingkat_'.$v)])->all();

        return [
            Field::radio('tingkat')->label($t('tingkat'))->options($tingkat)->default(Wilayah::DUSUN)->required(),
            Field::select('parent_id')->label($t('induk'))->help($t('induk_help'))->searchable()
                ->options(fn () => Wilayah::options(Wilayah::INDUK[$this->data['tingkat'] ?? ''] ?? Wilayah::DUSUN))
                ->visibleWhen('tingkat', [Wilayah::RW, Wilayah::RT])->rules(['nullable', 'integer', 'exists:desa_wilayah,id']),
            Field::text('nama')->label($t('nama'))->help($t('nama_help'))->required()->rules(['max:100']),
            Grid::make(2, [
                Field::text('ketua')->label($t('ketua'))->rules(['nullable', 'max:100']),
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        $induk = Wilayah::INDUK[$data['tingkat'] ?? ''] ?? null;
        $parent = $induk !== null && ($data['parent_id'] ?? null) !== null ? Wilayah::query()->find((int) $data['parent_id']) : null;
        if ($induk !== null && $parent?->tingkat !== $induk) {
            throw ValidationException::withMessages(['data.parent_id' => __('desa::desa.wilayah.induk_wajib', ['tingkat' => __('desa::desa.wilayah.tingkat_'.$induk)])]);
        }
        // An area that has sub-areas keeps its level (RTs would end up under the wrong kind of parent).
        if ($record instanceof Wilayah && $record->exists && $record->tingkat !== $data['tingkat'] && $record->children()->exists()) {
            throw ValidationException::withMessages(['data.tingkat' => __('desa::desa.wilayah.tingkat_terkunci')]);
        }
        $data['parent_id'] = $parent?->getKey();
        parent::fillRecord($record, $data);
    }
}

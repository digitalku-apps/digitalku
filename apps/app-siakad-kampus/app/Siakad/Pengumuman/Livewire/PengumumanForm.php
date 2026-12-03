<?php

declare(strict_types=1);

namespace App\Siakad\Pengumuman\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Pengumuman\Kirim;
use App\Siakad\Pengumuman\Models\Pengumuman;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class PengumumanForm extends MasterForm
{
    protected function model(): string
    {
        return Pengumuman::class;
    }

    protected function permission(): string
    {
        return 'siakad.pengumuman';
    }

    protected function drawerName(): string
    {
        return 'siakad-pengumuman-form';
    }

    protected function drawerSize(): string
    {
        return 'lg';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.pengumuman.create' : 'siakad::siakad.pengumuman.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.pengumuman.'.$k);
        $prodi = Prodi::options();
        // Staff limited to some programs must address one of them; only unrestricted staff may write to everyone.
        $allPrograms = count($prodi) === Prodi::withoutDataScope()->count();
        $prodiField = Field::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->options($prodi)
            ->rules([$allPrograms ? 'nullable' : 'required', Rule::in(array_map('strval', array_keys($prodi)))]);
        $prodiField = $allPrograms ? $prodiField->placeholder($t('all_prodi'))->help($t('prodi_help')) : $prodiField->required();

        return [
            Field::text('judul')->label($t('judul'))->required()->rules(['max:200']),
            Field::textarea('isi')->label($t('isi'))->required()->rows(6)->rules(['max:5000']),
            Grid::make(3, [
                $prodiField,
                Field::number('angkatan')->label($t('angkatan'))->help($t('angkatan_help'))->rules(['nullable', 'integer', 'min:1990', 'max:2100']),
                Field::select('peran')->label($t('peran'))->placeholder($t('peran_list.semua'))
                    ->options(collect(Pengumuman::PERAN)->mapWithKeys(fn ($p) => [$p => $t('peran_list.'.$p)])->all())
                    ->rules(['nullable', Rule::in(Pengumuman::PERAN)]),
            ]),
            Grid::make(2, [
                Field::datetime('terbit_at')->label($t('terbit_at'))->required()->default(now((string) preference('general.regional.timezone', null, config('app.timezone')))->format('Y-m-d\TH:i'))->help($t('terbit_help'))->rules(['date']),
                Field::date('berakhir')->label($t('berakhir'))->help($t('berakhir_help'))->rules(['nullable', 'date', function (string $attribute, mixed $value, \Closure $fail) {
                    $terbit = (string) ($this->data['terbit_at'] ?? '');
                    if (is_string($value) && $value !== '' && $terbit !== '' && $value < substr($terbit, 0, 10)) {
                        $fail(__('siakad::siakad.pengumuman.berakhir_before'));
                    }
                }]),
            ]),
            Field::toggle('publik')->label($t('publik'))->help($t('publik_help'))->default(false),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        foreach (['prodi_id', 'angkatan', 'peran', 'berakhir'] as $key) {
            $data[$key] = isset($data[$key]) && $data[$key] !== '' ? $data[$key] : null;
        }
        parent::fillRecord($record, $data);
        if (! $record->exists) {
            $record->forceFill(['user_id' => auth()->id()]);
        }
    }

    protected function afterPersist(Model $record, array $data): void
    {
        if ($record instanceof Pengumuman) {
            app(Kirim::class)->satu($record->refresh());
        }
    }
}

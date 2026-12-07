<?php

declare(strict_types=1);

namespace App\Desa\Penduduk\Livewire;

use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Profil\Models\Wilayah;
use App\Desa\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class PendudukForm extends MasterForm
{
    protected function model(): string
    {
        return Penduduk::class;
    }

    protected function permission(): string
    {
        return 'desa.penduduk';
    }

    protected function drawerName(): string
    {
        return 'desa-penduduk-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.penduduk.create' : 'desa::desa.penduduk.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.penduduk.'.$k);
        $pilih = fn (string $f) => Field::select($f)->label($t($f))->options(Penduduk::opsi($f));

        return [
            Grid::make(2, [
                Field::text('nik')->label($t('nik'))->help($t('nik_help'))->required()->rules(['regex:/^[0-9]{16}$/']),
                Field::text('no_kk')->label($t('no_kk'))->rules(['nullable', 'regex:/^[0-9]{16}$/']),
            ]),
            Field::text('nama')->label($t('nama'))->required()->rules(['max:150']),
            Grid::make(2, [
                $pilih('jenis_kelamin')->required(),
                $pilih('status')->required()->default(Penduduk::HIDUP),
                Field::text('tempat_lahir')->label($t('tempat_lahir'))->rules(['nullable', 'max:100']),
                Field::date('tanggal_lahir')->label($t('tanggal_lahir'))->required()->rules(['before_or_equal:today', 'after:1900-01-01']),
            ]),
            Field::select('wilayah_id')->label($t('wilayah'))->help($t('wilayah_help'))->searchable()->options(fn () => Wilayah::semuaOptions())
                ->rules(['nullable', 'integer', 'exists:desa_wilayah,id']),
            Field::text('alamat')->label($t('alamat'))->rules(['nullable', 'max:255']),
            Grid::make(2, [
                $pilih('agama'),
                $pilih('status_perkawinan'),
                $pilih('pendidikan'),
                $pilih('pekerjaan'),
            ]),
        ];
    }

    /** NIK/KK are hidden from toArray(); add them back for the edit form only. */
    protected function load(string|int $id): array
    {
        $values = parent::load($id);
        $p = Penduduk::query()->findOrFail($id);

        return ['nik' => $p->nik, 'no_kk' => $p->no_kk] + $values;
    }

    protected function fillRecord(Model $record, array $data): void
    {
        $nik = Penduduk::digit((string) ($data['nik'] ?? ''));
        if (Penduduk::query()->nik($nik)->whereKeyNot($record->getKey() ?? 0)->exists()) {
            throw ValidationException::withMessages(['data.nik' => __('desa::desa.penduduk.nik_terpakai')]);
        }
        parent::fillRecord($record, $data);
    }
}

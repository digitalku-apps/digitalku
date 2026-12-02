<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Orang\Akun;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Digitalku\Core\UI\Form\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DosenForm extends MasterForm
{
    protected function model(): string
    {
        return Dosen::class;
    }

    protected function permission(): string
    {
        return 'siakad.dosen';
    }

    protected function drawerName(): string
    {
        return 'siakad-dosen-form';
    }

    protected function drawerSize(): string
    {
        return 'lg';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.dosen.create' : 'siakad::siakad.dosen.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.dosen.'.$k);
        $prodi = Prodi::options();
        $id = fn (string $name, int $max) => Field::text($name)->label(strtoupper($name))->unique('sia_dosen')->rules(['max:'.$max, 'regex:/^[0-9A-Za-z.\-]+$/']);

        return [
            Section::make($t('identity'), [
                Grid::make(3, [
                    Field::text('gelar_depan')->label($t('gelar_depan'))->rules(['max:30'])->placeholder('Dr.'),
                    Field::text('nama')->label($t('nama'))->required()->rules(['max:150']),
                    Field::text('gelar_belakang')->label($t('gelar_belakang'))->rules(['max:50'])->placeholder('M.Kom.'),
                ]),
                Grid::make(2, [
                    $id('nidn', 20)->help($t('nidn_help')), $id('nidk', 20), $id('nuptk', 20), $id('nip', 30),
                ]),
            ]),
            Section::make($t('employment'), [
                Grid::make(2, [
                    Field::select('prodi_id')->label($t('homebase'))->options($prodi)->rules(['nullable', Rule::in(array_map('strval', array_keys($prodi)))]),
                    Field::select('jabatan_fungsional')->label($t('jabatan'))->options(array_combine(Dosen::JABATAN, Dosen::JABATAN)),
                    Field::select('status')->label(__('siakad::siakad.status'))->required()->default('aktif')
                        ->options(collect(Dosen::STATUS)->mapWithKeys(fn ($s) => [$s => $t('status_list.'.$s)])->all()),
                    Field::radio('jenis_kelamin')->label($t('jenis_kelamin'))->options(['L' => $t('jk.L'), 'P' => $t('jk.P')]),
                    Field::email('email')->label('Email')->rules(['max:150']),
                    Field::tel('telepon')->label($t('telepon'))->rules(['max:30']),
                ]),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        foreach (['nidn', 'nidk', 'nuptk', 'nip'] as $key) {
            $data[$key] = isset($data[$key]) && trim((string) $data[$key]) !== '' ? trim((string) $data[$key]) : null;
        }
        if ($data['nidn'] === null && $data['nidk'] === null && $data['nuptk'] === null && $data['nip'] === null) {
            throw ValidationException::withMessages(['data.nidn' => __('siakad::siakad.dosen.id_required')]);
        }

        parent::fillRecord($record, $data);
    }

    protected function afterPersist(Model $record, array $data): void
    {
        if (! $record instanceof Dosen) {
            return;
        }

        $result = app(Akun::class)->sync($record->user, (string) $record->username(), $record->namaLengkap(), $record->email, 'dosen',
            in_array($record->status, Dosen::CAN_SIGN_IN, true), 'data.nidn');
        if ($record->user_id === null) {
            $record->forceFill(['user_id' => $result['user']->getKey()])->saveQuietly();
        }
        if ($result['password'] !== null) {
            $this->dispatch('siakad-credentials', name: $record->namaLengkap(), username: (string) $result['user']->getAttribute('username'), password: $result['password']);
        }
    }

    protected function save(array $data): mixed
    {
        return DB::transaction(fn () => parent::save($data));
    }
}

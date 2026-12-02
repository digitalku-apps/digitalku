<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Livewire;

use App\Siakad\Akademik\Models\Kurikulum;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Orang\Akun;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Support\MasterForm;
use App\Siakad\Support\ValidPattern;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Digitalku\Core\UI\Form\Tab;
use Digitalku\Core\UI\Form\Tabs;
use Digitalku\Modules\Feeder\References;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MahasiswaForm extends MasterForm
{
    protected function model(): string
    {
        return Mahasiswa::class;
    }

    protected function permission(): string
    {
        return 'siakad.mahasiswa';
    }

    protected function drawerName(): string
    {
        return 'siakad-mahasiswa-form';
    }

    protected function drawerSize(): string
    {
        return 'xl';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.mahasiswa.create' : 'siakad::siakad.mahasiswa.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.mahasiswa.'.$k);
        $prodi = Prodi::options();
        $prodiId = is_numeric($this->data['prodi_id'] ?? null) ? (int) $this->data['prodi_id'] : null;
        $kurikulum = $prodiId === null ? [] : Kurikulum::query()->where('prodi_id', $prodiId)->orderByDesc('tahun_mulai')->pluck('nama', 'id')->all();
        $dosen = Dosen::options($prodiId);
        $list = fn (array $values, string $prefix) => collect($values)->mapWithKeys(fn ($v) => [$v => $t($prefix.'.'.$v)])->all();
        $nimRules = ['max:30'];
        if (($pattern = (string) setting('akademik.mahasiswa.nim_pattern', '')) !== '') {
            $nimRules[] = 'regex:'.ValidPattern::compile($pattern);
        }

        $nim = Field::text('nim')->label('NIM')->required()->unique('sia_mahasiswa')->rules($nimRules);
        if ($pattern !== '') {
            $nim->help($t('nim_pattern_help'));
        }

        return [
            Tabs::make([
                Tab::make($t('tab_academic'), [
                    Grid::make(2, [
                        $nim,
                        Field::text('nama')->label($t('nama'))->required()->rules(['max:150']),
                        Field::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->required()->options($prodi)
                            ->rules([Rule::in(array_map('strval', array_keys($prodi)))]),
                        Field::select('kurikulum_id')->label(__('siakad::siakad.kurikulum.title'))->options($kurikulum)
                            ->rules(['nullable', Rule::in(array_map('strval', array_keys($kurikulum)))]),
                        Field::number('angkatan')->label($t('angkatan'))->required()->default((int) now()->format('Y'))->rules(['integer', 'min:1990', 'max:2100']),
                        Field::select('semester_masuk_id')->label($t('semester_masuk'))->options(fn () => Semester::options())->rules(['nullable', 'exists:sia_semester,id']),
                        Field::select('kelas_program')->label($t('kelas_program'))->required()->default('reguler')->options($list(Mahasiswa::KELAS_PROGRAM, 'kelas_list')),
                        Field::select('status_masuk')->label($t('status_masuk'))->required()->default('baru')->options(['baru' => $t('masuk_list.baru'), 'pindahan' => $t('masuk_list.pindahan')]),
                        Field::text('jalur_masuk')->label($t('jalur_masuk'))->rules(['max:50'])->placeholder('SNBP, SNBT, Mandiri…'),
                        Field::select('id_jalur_masuk')->label($t('jalur_feeder'))->help($t('wilayah_help'))
                            ->options(fn () => self::referensi('jalur_masuk'))->rules(['nullable', 'string', 'max:10']),
                        Field::select('dosen_wali_id')->label($t('dosen_wali'))->options($dosen)->searchable()
                            ->rules(['nullable', Rule::in(array_map('strval', array_keys($dosen)))]),
                    ]),
                ]),
                Tab::make($t('tab_biodata'), [
                    Grid::make(2, [
                        Field::text('nik')->label('NIK')->rules(['nullable', 'digits:16']),
                        Field::text('nisn')->label('NISN')->rules(['nullable', 'digits:10']),
                        Field::text('tempat_lahir')->label($t('tempat_lahir'))->rules(['max:100']),
                        Field::date('tanggal_lahir')->label($t('tanggal_lahir'))->rules(['nullable', 'date', 'before:today']),
                        Field::radio('jenis_kelamin')->label(__('siakad::siakad.dosen.jenis_kelamin'))->options(['L' => __('siakad::siakad.dosen.jk.L'), 'P' => __('siakad::siakad.dosen.jk.P')]),
                        Field::select('agama')->label($t('agama'))->options($list(Mahasiswa::AGAMA, 'agama_list')),
                        Field::text('kewarganegaraan')->label($t('kewarganegaraan'))->default('ID')->rules(['size:2', 'alpha']),
                        Field::tel('telepon')->label(__('siakad::siakad.dosen.telepon'))->rules(['max:30']),
                        Field::email('email')->label('Email')->rules(['max:150']),
                    ]),
                    Field::textarea('alamat')->label($t('alamat'))->rows(2)->rules(['max:500']),
                    Grid::make(2, [
                        Field::text('kelurahan')->label($t('kelurahan'))->rules(['max:60']),
                        Field::select('id_wilayah')->label($t('wilayah'))->help($t('wilayah_help'))->searchable()
                            ->options(fn () => self::referensi('wilayah', 3))->rules(['nullable', 'string', 'max:10']),
                    ]),
                ]),
                Tab::make($t('tab_lulus'), [
                    Grid::make(2, [
                        Field::text('nomor_sk_yudisium')->label($t('nomor_sk_yudisium'))->help($t('lulus_help'))->rules(['max:80']),
                        Field::date('tanggal_sk_yudisium')->label($t('tanggal_sk_yudisium'))->rules(['nullable', 'date']),
                        Field::text('nomor_ijazah')->label($t('nomor_ijazah'))->rules(['max:80']),
                    ]),
                ]),
                Tab::make($t('tab_family'), [
                    Grid::make(2, [
                        Field::text('nama_ibu')->label($t('nama_ibu'))->rules(['max:150'])->help($t('nama_ibu_help')),
                        Field::text('nik_ibu')->label($t('nik_ibu'))->rules(['nullable', 'digits:16']),
                        Field::text('nama_ayah')->label($t('nama_ayah'))->rules(['max:150']),
                        Field::text('nama_wali')->label($t('nama_wali'))->rules(['max:150']),
                    ]),
                ]),
            ]),
        ];
    }

    /** @return array<string, string> a Feeder reference list (pulled on the Neo Feeder page), empty without the module */
    private static function referensi(string $kind, ?int $level = null): array
    {
        return class_exists(References::class) ? app(References::class)->options($kind, $level) : [];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        $data['kewarganegaraan'] = strtoupper((string) ($data['kewarganegaraan'] ?? 'ID')) ?: 'ID';
        // The program decides which curricula and status apply; reject a curriculum of another program.
        if (! empty($data['kurikulum_id']) && ! Kurikulum::withoutDataScope()->whereKey($data['kurikulum_id'])->where('prodi_id', $data['prodi_id'] ?? 0)->exists()) {
            throw ValidationException::withMessages(['data.kurikulum_id' => __('validation.in', ['attribute' => __('siakad::siakad.kurikulum.title')])]);
        }

        parent::fillRecord($record, $data);
    }

    protected function afterPersist(Model $record, array $data): void
    {
        if (! $record instanceof Mahasiswa) {
            return;
        }

        $result = app(Akun::class)->sync($record->user, $record->nim, $record->nama, $record->email, 'mahasiswa',
            in_array($record->status, Mahasiswa::CAN_SIGN_IN, true), 'data.nim');
        if ($record->user_id === null) {
            $record->forceFill(['user_id' => $result['user']->getKey()])->saveQuietly();
        }
        if ($result['password'] !== null) {
            $this->dispatch('siakad-credentials', name: $record->nama, username: (string) $result['user']->getAttribute('username'), password: $result['password']);
        }
    }

    protected function save(array $data): mixed
    {
        return DB::transaction(fn () => parent::save($data));
    }
}

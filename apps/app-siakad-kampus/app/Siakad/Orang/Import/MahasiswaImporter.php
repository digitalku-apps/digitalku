<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Import;

use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Support\ValidPattern;
use Digitalku\Core\Auth\PasswordRules;
use Digitalku\Modules\ImportExport\Import\ImportColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Students from Excel/CSV (spec 20 §3, §91): NIM is the key; each new student gets a sign-in account. */
class MahasiswaImporter extends OrangImporter
{
    public function key(): string
    {
        return 'siakad.mahasiswa';
    }

    public function label(): string
    {
        return __('siakad::siakad.mahasiswa.title');
    }

    public function description(): ?string
    {
        return __('siakad::siakad.import.mahasiswa_description');
    }

    public function permission(): ?string
    {
        return 'siakad.mahasiswa.create';
    }

    public function keyColumn(): ?string
    {
        return 'nim';
    }

    public function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.mahasiswa.'.$k);
        $h = fn (string $k, array $r = []) => __('siakad::siakad.import.'.$k, $r);
        $nimRules = ['string', 'max:30'];
        if (($pattern = (string) setting('akademik.mahasiswa.nim_pattern', '')) !== '') {
            $nimRules[] = 'regex:'.ValidPattern::compile($pattern);
        }

        return [
            ImportColumn::make('nim')->label('NIM')->required()->rules($nimRules)->example('2025010001'),
            ImportColumn::make('nama')->label($t('nama'))->required()->rules(['string', 'max:150'])->example('Ani Lestari')->aliases(['nama lengkap', 'name']),
            ImportColumn::make('prodi')->label(__('siakad::siakad.prodi.title'))->required()->rules([$this->prodiRule()])->example($this->exampleProdi())
                ->hint($h('prodi_hint'))->aliases(['kode prodi', 'program studi', 'program']),
            ImportColumn::make('angkatan')->label($t('angkatan'))->required()->rules(['integer', 'min:1990', 'max:2100'])->example((string) now()->year),
            ImportColumn::make('kelas_program')->label($t('kelas_program'))->rules([$this->choiceRule(Mahasiswa::KELAS_PROGRAM)])->example('reguler')
                ->hint($h('choices', ['values' => implode(', ', Mahasiswa::KELAS_PROGRAM)])),
            ImportColumn::make('status_masuk')->label($t('status_masuk'))->rules([$this->choiceRule(['baru', 'pindahan'])])->example('baru')
                ->hint($h('choices', ['values' => 'baru, pindahan'])),
            ImportColumn::make('jalur_masuk')->label($t('jalur_masuk'))->rules(['string', 'max:50'])->example('SNBP'),
            ImportColumn::make('dosen_wali')->label($t('dosen_wali'))->rules([function (string $a, mixed $v, \Closure $fail) {
                if ($v !== null && $v !== '' && $this->dosenId($v) === null) {
                    $fail(__('siakad::siakad.import.unknown_dosen', ['value' => (string) $v]));
                }
            }])->hint($h('dosen_hint'))->example('0011223344'),
            ImportColumn::make('email')->label('Email')->rules(['string', 'email', 'max:150'])->example('ani@mahasiswa.ac.id'),
            ImportColumn::make('telepon')->label(__('siakad::siakad.dosen.telepon'))->rules(['string', 'max:30'])->example('081234567890'),
            ImportColumn::make('nik')->label('NIK')->rules(['digits:16'])->example('3201010101010001'),
            ImportColumn::make('nisn')->label('NISN')->rules(['digits:10']),
            ImportColumn::make('tempat_lahir')->label($t('tempat_lahir'))->rules(['string', 'max:100'])->example('Bandung'),
            ImportColumn::make('tanggal_lahir')->label($t('tanggal_lahir'))->date()->rules(['date', 'before:today'])->example('15/08/2007'),
            ImportColumn::make('jenis_kelamin')->label(__('siakad::siakad.dosen.jenis_kelamin'))->rules([$this->choiceRule(['L', 'P'])])->example('P')->aliases(['jk', 'gender']),
            ImportColumn::make('agama')->label($t('agama'))->rules([$this->choiceRule(Mahasiswa::AGAMA)])->example('islam')
                ->hint($h('choices', ['values' => implode(', ', Mahasiswa::AGAMA)])),
            ImportColumn::make('nama_ibu')->label($t('nama_ibu'))->rules(['string', 'max:150']),
            ImportColumn::make('alamat')->label($t('alamat'))->rules(['string', 'max:500']),
            ImportColumn::make('password')->label(__('siakad::siakad.akun.password'))->rules(['string', PasswordRules::make()])->hint($h('password_hint'))->aliases(['kata sandi']),
        ];
    }

    /** @return list<string> */
    public function instructions(): array
    {
        $wali = Dosen::withoutDataScope()->where('status', 'aktif')->orderBy('nama')->limit(200)->get()
            ->map(fn (Dosen $d) => $d->username().' = '.$d->namaLengkap())->implode('; ');

        return [
            __('siakad::siakad.import.account_note', ['id' => 'NIM']),
            $this->prodiList(),
            __('siakad::siakad.import.dosen_list', ['list' => $wali !== '' ? $wali : '—']),
        ];
    }

    public function find(array $row): ?Model
    {
        $nim = $row['nim'] ?? null;

        return is_string($nim) && $nim !== '' ? Mahasiswa::query()->where('nim', $nim)->first() : null;
    }

    public function rules(array $row, ?Model $existing): array
    {
        $unique = Rule::unique('sia_mahasiswa', 'nim');

        return array_merge_recursive(
            ['nim' => [$existing !== null ? $unique->ignore($existing->getKey()) : $unique]],
            $this->accountRules('nim', is_string($row['nim'] ?? null) ? $row['nim'] : null, $existing),
        );
    }

    public function create(array $row): void
    {
        $mahasiswa = new Mahasiswa;
        $mahasiswa->fill(['kelas_program' => 'reguler', 'status_masuk' => 'baru', 'kewarganegaraan' => 'ID', ...self::filled($this->attributes($row))])->save();
        $this->account($mahasiswa, $row);
    }

    public function update(Model $record, array $row): void
    {
        /** @var Mahasiswa $record */
        $record->fill(self::filled($this->attributes($row)))->save();
        $this->account($record, $row);
    }

    /** @param  array<string, mixed>  $row */
    private function account(Mahasiswa $mahasiswa, array $row): void
    {
        $user = $this->syncAccount($mahasiswa->user, $mahasiswa->nim, $mahasiswa->nama, $mahasiswa->email, 'mahasiswa',
            in_array($mahasiswa->status, Mahasiswa::CAN_SIGN_IN, true), $row['password'] ?? null);
        if ($mahasiswa->user_id === null) {
            $mahasiswa->tautkanAkun((int) $user->getKey());
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function attributes(array $row): array
    {
        return [
            'nim' => $row['nim'],
            'nama' => $row['nama'],
            'prodi_id' => $this->prodiId($row['prodi']),
            'angkatan' => (int) $row['angkatan'],
            'kelas_program' => $this->choice($row['kelas_program'] ?? null, Mahasiswa::KELAS_PROGRAM),
            'status_masuk' => $this->choice($row['status_masuk'] ?? null, ['baru', 'pindahan']),
            'jalur_masuk' => $row['jalur_masuk'] ?? null,
            'dosen_wali_id' => $this->dosenId($row['dosen_wali'] ?? null),
            'email' => isset($row['email']) && $row['email'] !== '' ? mb_strtolower((string) $row['email']) : null,
            'telepon' => $row['telepon'] ?? null,
            'nik' => $row['nik'] ?? null,
            'nisn' => $row['nisn'] ?? null,
            'tempat_lahir' => $row['tempat_lahir'] ?? null,
            'tanggal_lahir' => $row['tanggal_lahir'] ?? null,
            'jenis_kelamin' => $this->choice($row['jenis_kelamin'] ?? null, ['L', 'P']),
            'agama' => $this->choice($row['agama'] ?? null, Mahasiswa::AGAMA),
            'nama_ibu' => $row['nama_ibu'] ?? null,
            'alamat' => $row['alamat'] ?? null,
        ];
    }
}

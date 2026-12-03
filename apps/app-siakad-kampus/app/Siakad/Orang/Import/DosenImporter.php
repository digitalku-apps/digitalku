<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Import;

use App\Siakad\Orang\Models\Dosen;
use Digitalku\Core\Auth\PasswordRules;
use Digitalku\Modules\ImportExport\Import\ImportColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Lecturers from Excel/CSV (spec 20 §3, §91): matched on NIDN/NIDK/NUPTK/NIP; each new lecturer gets a sign-in account. */
class DosenImporter extends OrangImporter
{
    private const IDS = ['nidn', 'nidk', 'nuptk', 'nip'];

    public function key(): string
    {
        return 'siakad.dosen';
    }

    public function label(): string
    {
        return __('siakad::siakad.dosen.title');
    }

    public function description(): ?string
    {
        return __('siakad::siakad.import.dosen_description');
    }

    public function permission(): ?string
    {
        return 'siakad.dosen.create';
    }

    public function keyColumn(): ?string
    {
        return 'nidn';
    }

    public function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.dosen.'.$k);
        $h = fn (string $k, array $r = []) => __('siakad::siakad.import.'.$k, $r);
        $id = fn (string $name, int $max) => ImportColumn::make($name)->label(strtoupper($name))->rules(['string', 'max:'.$max, 'regex:/^[0-9A-Za-z.\-]+$/']);
        $status = Dosen::STATUS;

        return [
            $id('nidn', 20)->example('0011223344')->hint($h('id_hint')),
            $id('nidk', 20),
            $id('nuptk', 20),
            $id('nip', 30),
            ImportColumn::make('gelar_depan')->label($t('gelar_depan'))->rules(['string', 'max:30'])->example('Dr.'),
            ImportColumn::make('nama')->label($t('nama'))->required()->rules(['string', 'max:150'])->example('Budi Santoso')->aliases(['nama lengkap', 'name']),
            ImportColumn::make('gelar_belakang')->label($t('gelar_belakang'))->rules(['string', 'max:50'])->example('M.Kom.'),
            ImportColumn::make('prodi')->label($t('homebase'))->rules([$this->prodiRule()])->example($this->exampleProdi())->hint($h('prodi_hint'))->aliases(['kode prodi', 'program studi', 'prodi']),
            ImportColumn::make('jabatan_fungsional')->label($t('jabatan'))->rules([$this->choiceRule(Dosen::JABATAN)])->example('Lektor')
                ->hint($h('choices', ['values' => implode(', ', Dosen::JABATAN)])),
            ImportColumn::make('status')->label(__('siakad::siakad.status'))->rules([$this->choiceRule($status)])->example('aktif')
                ->hint($h('choices', ['values' => implode(', ', $status)])),
            ImportColumn::make('jenis_kelamin')->label($t('jenis_kelamin'))->rules([$this->choiceRule(['L', 'P'])])->example('L')->aliases(['jk', 'gender']),
            ImportColumn::make('email')->label('Email')->rules(['string', 'email', 'max:150'])->example('budi@kampus.ac.id'),
            ImportColumn::make('telepon')->label($t('telepon'))->rules(['string', 'max:30']),
            ImportColumn::make('password')->label(__('siakad::siakad.akun.password'))->rules(['string', PasswordRules::make()])->hint($h('password_hint'))->aliases(['kata sandi']),
        ];
    }

    /** @return list<string> */
    public function instructions(): array
    {
        return [__('siakad::siakad.import.account_note', ['id' => 'NIDN / NIDK / NUPTK / NIP']), $this->prodiList()];
    }

    public function find(array $row): ?Model
    {
        foreach (self::IDS as $column) {
            $value = $row[$column] ?? null;
            if (is_string($value) && $value !== '') {
                return Dosen::query()->where($column, $value)->first();
            }
        }

        return null;
    }

    public function rules(array $row, ?Model $existing): array
    {
        $rules = [];
        foreach (self::IDS as $column) {
            $unique = Rule::unique('sia_dosen', $column);
            $rules[$column] = [$existing !== null ? $unique->ignore($existing->getKey()) : $unique];
        }
        $rules['nidn'][] = 'required_without_all:nidk,nuptk,nip';

        return array_merge_recursive($rules, $this->accountRules('nidn', $this->username($row), $existing));
    }

    public function create(array $row): void
    {
        $dosen = new Dosen;
        $dosen->fill(['status' => 'aktif', ...self::filled($this->attributes($row))])->save();
        $this->account($dosen, $row);
    }

    public function update(Model $record, array $row): void
    {
        /** @var Dosen $record */
        $record->fill(self::filled($this->attributes($row)))->save();
        $this->account($record, $row);
    }

    /** @param  array<string, mixed>  $row */
    private function account(Dosen $dosen, array $row): void
    {
        $user = $this->syncAccount($dosen->user, (string) $dosen->username(), $dosen->namaLengkap(), $dosen->email, 'dosen',
            in_array($dosen->status, Dosen::CAN_SIGN_IN, true), $row['password'] ?? null);
        if ($dosen->user_id === null) {
            $dosen->forceFill(['user_id' => $user->getKey()])->saveQuietly();
        }
    }

    /** @param  array<string, mixed>  $row */
    private function username(array $row): ?string
    {
        foreach (self::IDS as $column) {
            if (is_string($row[$column] ?? null) && $row[$column] !== '') {
                return $row[$column];
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function attributes(array $row): array
    {
        return [
            'nidn' => $row['nidn'] ?? null,
            'nidk' => $row['nidk'] ?? null,
            'nuptk' => $row['nuptk'] ?? null,
            'nip' => $row['nip'] ?? null,
            'gelar_depan' => $row['gelar_depan'] ?? null,
            'nama' => $row['nama'],
            'gelar_belakang' => $row['gelar_belakang'] ?? null,
            'prodi_id' => $this->prodiId($row['prodi'] ?? null),
            'jabatan_fungsional' => $this->choice($row['jabatan_fungsional'] ?? null, Dosen::JABATAN),
            'status' => $this->choice($row['status'] ?? null, Dosen::STATUS),
            'jenis_kelamin' => $this->choice($row['jenis_kelamin'] ?? null, ['L', 'P']),
            'email' => isset($row['email']) && $row['email'] !== '' ? mb_strtolower((string) $row['email']) : null,
            'telepon' => $row['telepon'] ?? null,
        ];
    }
}

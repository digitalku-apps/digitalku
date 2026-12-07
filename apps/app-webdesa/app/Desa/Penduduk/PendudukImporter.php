<?php

declare(strict_types=1);

namespace App\Desa\Penduduk;

use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Profil\Models\Wilayah;
use Digitalku\Modules\ImportExport\Import\ImportColumn;
use Digitalku\Modules\ImportExport\Import\Importer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Residents from Excel/CSV (spec 50 §9). NIK and KK must be 16 digits; option columns accept the usual
 * spellings ("Laki-laki", "SLTA/Sederajat", …); dusun/RW/RT are matched to existing areas by name.
 * In "add + update" mode a resident is matched on NIK (through the hash).
 */
class PendudukImporter extends Importer
{
    /** @var array<string, int|null> */
    private array $wilayahCache = [];

    public function key(): string
    {
        return 'desa.penduduk';
    }

    public function label(): string
    {
        return __('desa::desa.penduduk.impor_label');
    }

    public function description(): ?string
    {
        return __('desa::desa.penduduk.impor_deskripsi');
    }

    public function permission(): ?string
    {
        return 'desa.penduduk.create';
    }

    public function columns(): array
    {
        $t = fn (string $k) => 'desa::desa.penduduk.'.$k;
        $nomor = ['required', 'regex:/^[0-9]{16}$/'];

        return [
            ImportColumn::make('nik')->label($t('nik'))->required()->rules($nomor)->example('3201010101900001')->hint($t('impor_nik_hint')),
            ImportColumn::make('no_kk')->label($t('no_kk'))->rules(['nullable', 'regex:/^[0-9]{16}$/'])->example('3201010101900100')->aliases(['kk', 'nomor kk', 'no kk']),
            ImportColumn::make('nama')->label($t('nama'))->required()->rules(['string', 'max:150'])->example('Siti Aminah')->aliases(['nama lengkap']),
            ImportColumn::make('jenis_kelamin')->label($t('jenis_kelamin'))->required()->rules(['string', 'max:20'])->example('Perempuan')->aliases(['jk', 'l/p', 'gender']),
            ImportColumn::make('tempat_lahir')->label($t('tempat_lahir'))->rules(['nullable', 'string', 'max:100'])->example('Bogor'),
            ImportColumn::make('tanggal_lahir')->label($t('tanggal_lahir'))->required()->date()->rules(['date', 'before_or_equal:today', 'after:1900-01-01'])->example('1990-01-01')->aliases(['tgl lahir']),
            ImportColumn::make('dusun')->label($t('dusun'))->rules(['nullable', 'string', 'max:100'])->example('Krajan'),
            ImportColumn::make('rw')->label($t('rw'))->rules(['nullable', 'string', 'max:20'])->example('01'),
            ImportColumn::make('rt')->label($t('rt'))->rules(['nullable', 'string', 'max:20'])->example('02'),
            ImportColumn::make('alamat')->label($t('alamat'))->rules(['nullable', 'string', 'max:255'])->example('Jl. Melati No. 5'),
            ImportColumn::make('agama')->label($t('agama'))->rules(['nullable', 'string', 'max:60'])->example('Islam'),
            ImportColumn::make('pendidikan')->label($t('pendidikan'))->rules(['nullable', 'string', 'max:60'])->example('SLTA/Sederajat'),
            ImportColumn::make('pekerjaan')->label($t('pekerjaan'))->rules(['nullable', 'string', 'max:60'])->example('Petani'),
            ImportColumn::make('status_perkawinan')->label($t('status_perkawinan'))->rules(['nullable', 'string', 'max:40'])->example('Kawin')->aliases(['status kawin']),
            ImportColumn::make('status')->label($t('status'))->rules(['nullable', 'string', 'max:20'])->example('Hidup'),
        ];
    }

    public function instructions(): array
    {
        return [__('desa::desa.penduduk.impor_instruksi_nomor'), __('desa::desa.penduduk.impor_instruksi_wilayah'), __('desa::desa.penduduk.impor_instruksi_opsi')];
    }

    public function keyColumn(): ?string
    {
        return 'nik';
    }

    public function find(array $row): ?Model
    {
        $nik = Penduduk::digit((string) ($row['nik'] ?? ''));

        return strlen($nik) === 16 ? Penduduk::query()->nik($nik)->first() : null;
    }

    public function authorizeRow(array $row, ?Model $existing): ?string
    {
        if (Penduduk::nilaiDari('jenis_kelamin', $row['jenis_kelamin'] ?? null) === null) {
            return __('desa::desa.penduduk.impor_tidak_dikenal', ['kolom' => __('desa::desa.penduduk.jenis_kelamin'), 'nilai' => (string) ($row['jenis_kelamin'] ?? '')]);
        }
        foreach (['agama', 'pendidikan', 'status_perkawinan', 'status'] as $f) {
            if (filled($row[$f] ?? null) && Penduduk::nilaiDari($f, $row[$f]) === null) {
                return __('desa::desa.penduduk.impor_tidak_dikenal', ['kolom' => __('desa::desa.penduduk.'.$f), 'nilai' => (string) $row[$f]]);
            }
        }
        if (filled($row['dusun'] ?? null) && $this->wilayah($row) === null) {
            return __('desa::desa.penduduk.impor_wilayah_tidak_ada', ['wilayah' => implode(' / ', array_filter([$row['dusun'], $row['rw'] ?? null, $row['rt'] ?? null]))]);
        }

        return null;
    }

    public function create(array $row): void
    {
        Penduduk::query()->create($this->nilai($row));
    }

    public function update(Model $record, array $row): void
    {
        $record->update($this->nilai($row));
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function nilai(array $row): array
    {
        $teks = fn (string $k) => filled($row[$k] ?? null) ? trim((string) $row[$k]) : null;

        return [
            'nik' => Penduduk::digit((string) $row['nik']),
            'no_kk' => $teks('no_kk'),
            'nama' => (string) $teks('nama'),
            'jenis_kelamin' => Penduduk::nilaiDari('jenis_kelamin', $row['jenis_kelamin']),
            'tempat_lahir' => $teks('tempat_lahir'),
            'tanggal_lahir' => $row['tanggal_lahir'],
            'wilayah_id' => filled($row['dusun'] ?? null) ? $this->wilayah($row) : null,
            'alamat' => $teks('alamat'),
            'agama' => Penduduk::nilaiDari('agama', $row['agama'] ?? null),
            'pendidikan' => Penduduk::nilaiDari('pendidikan', $row['pendidikan'] ?? null),
            'pekerjaan' => filled($row['pekerjaan'] ?? null) ? (Penduduk::nilaiDari('pekerjaan', $row['pekerjaan']) ?? 'lainnya') : null,
            'status_perkawinan' => Penduduk::nilaiDari('status_perkawinan', $row['status_perkawinan'] ?? null),
            'status' => Penduduk::nilaiDari('status', $row['status'] ?? null) ?? Penduduk::HIDUP,
        ];
    }

    /**
     * Deepest existing area named in the row (dusun → RW → RT); names compare loosely ("01" = "1", "Dusun Krajan" = "Krajan").
     *
     * @param  array<string, mixed>  $row
     */
    private function wilayah(array $row): ?int
    {
        $kunci = Str::lower(implode('|', [$row['dusun'] ?? '', $row['rw'] ?? '', $row['rt'] ?? '']));
        if (array_key_exists($kunci, $this->wilayahCache)) {
            return $this->wilayahCache[$kunci];
        }
        $id = null;
        $parent = null;
        foreach ([Wilayah::DUSUN => 'dusun', Wilayah::RW => 'rw', Wilayah::RT => 'rt'] as $tingkat => $kolom) {
            $nama = self::normal((string) ($row[$kolom] ?? ''), $tingkat);
            if ($nama === '') {
                break;
            }
            $w = Wilayah::query()->tingkat($tingkat)->where('parent_id', $parent)->get(['id', 'nama'])
                ->first(fn (Wilayah $w) => self::normal($w->nama, $tingkat) === $nama);
            if ($w === null) {
                $id = null;
                break;
            }
            $id = $parent = $w->id;
        }

        return $this->wilayahCache[$kunci] = $id;
    }

    private static function normal(string $nama, string $tingkat): string
    {
        $n = Str::lower(trim($nama));
        $n = (string) preg_replace('/^(dusun|dukuh|rw|rt)\.?\s*/', '', $n);

        return $tingkat === Wilayah::DUSUN ? $n : ltrim($n, '0');
    }
}

<?php

declare(strict_types=1);

namespace App\Desa\Penduduk\Models;

use App\Desa\Profil\Models\Wilayah;
use App\Desa\Situs\Situs;
use App\Desa\Support\BlocksDeletion;
use App\Desa\Surat\Models\Surat;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Resident (spec 50 §9). NIK/KK are encrypted at rest, looked up through HMAC hashes, and shown masked.
 *
 * @property int $id
 * @property string $nik
 * @property string $nik_hash
 * @property string|null $no_kk
 * @property string|null $kk_hash
 * @property string $nama
 * @property string $jenis_kelamin
 * @property string|null $tempat_lahir
 * @property Carbon $tanggal_lahir
 * @property int|null $wilayah_id
 * @property string|null $alamat
 * @property string|null $agama
 * @property string|null $pendidikan
 * @property string|null $pekerjaan
 * @property string|null $status_perkawinan
 * @property string $status
 * @property-read Wilayah|null $wilayah
 */
class Penduduk extends Model implements BlocksDeletion
{
    use Auditable;

    public const HIDUP = 'hidup';

    /** Option lists (Dukcapil-style); labels live in desa::desa.penduduk.{field}_{value}. */
    public const OPSI = [
        'jenis_kelamin' => ['L', 'P'],
        'agama' => ['islam', 'kristen', 'katolik', 'hindu', 'buddha', 'konghucu', 'kepercayaan'],
        'pendidikan' => ['tidak_sekolah', 'belum_tamat_sd', 'sd', 'smp', 'sma', 'd1_d2', 'd3', 's1_d4', 's2', 's3'],
        'pekerjaan' => ['belum_bekerja', 'pelajar', 'mengurus_rumah_tangga', 'petani', 'peternak', 'nelayan', 'buruh_tani', 'buruh_harian',
            'pedagang', 'wiraswasta', 'karyawan_swasta', 'pns', 'tni_polri', 'guru', 'perangkat_desa', 'pensiunan', 'lainnya'],
        'status_perkawinan' => ['belum_kawin', 'kawin', 'cerai_hidup', 'cerai_mati'],
        'status' => ['hidup', 'meninggal', 'pindah'],
    ];

    protected $table = 'desa_penduduk';

    protected $guarded = ['id', 'nik_hash', 'kk_hash'];

    protected $hidden = ['nik', 'no_kk', 'nik_hash', 'kk_hash'];

    protected function casts(): array
    {
        return ['nik' => 'encrypted', 'no_kk' => 'encrypted', 'tanggal_lahir' => 'date', 'wilayah_id' => 'integer'];
    }

    /** Personal numbers never reach the audit log. */
    protected function auditOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()
            ->logExcept(['created_at', 'updated_at', 'nik', 'no_kk', 'nik_hash', 'kk_hash'])
            ->logOnlyDirty()->dontLogEmptyChanges();
    }

    /** @return BelongsTo<Wilayah, $this> */
    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function deletionBlocker(): ?string
    {
        return Surat::query()->where('penduduk_id', $this->id)->exists() ? __('desa::desa.penduduk.punya_surat') : null;
    }

    /** @param  Builder<self>  $query */
    public function scopeHidup(Builder $query): void
    {
        $query->where('status', self::HIDUP);
    }

    /** @param  Builder<self>  $query */
    public function scopeNik(Builder $query, string $nik): void
    {
        $query->where('nik_hash', self::hash($nik));
    }

    public static function hash(string $nomor): string
    {
        return hash_hmac('sha256', self::digit($nomor), 'desa-nik|'.config('app.key'));
    }

    public static function digit(?string $nomor): string
    {
        return preg_replace('/\D+/', '', (string) $nomor) ?? '';
    }

    /** "3201********0001" */
    public static function samar(?string $nomor): string
    {
        $d = self::digit($nomor);

        return strlen($d) > 8 ? substr($d, 0, 4).str_repeat('*', strlen($d) - 8).substr($d, -4) : str_repeat('*', strlen($d));
    }

    public function nikSamar(): string
    {
        return self::samar($this->nik);
    }

    public function umur(?Carbon $pada = null): int
    {
        return (int) $this->tanggal_lahir->diffInYears($pada ?? now(Situs::zona()), true);
    }

    /** @return array<string, string> value → label */
    public static function opsi(string $field): array
    {
        return collect(self::OPSI[$field])->mapWithKeys(fn ($v) => [$v => self::label($field, $v)])->all();
    }

    public static function label(string $field, ?string $value): string
    {
        return $value === null || $value === '' ? '–' : __('desa::desa.penduduk.'.$field.'_'.Str::lower($value));
    }

    /** Spreadsheet text ("Laki-laki", "SLTA/Sederajat", "Kawin", …) → stored value, or null when unknown. */
    public static function nilaiDari(string $field, mixed $teks): ?string
    {
        $t = self::kunci((string) $teks);
        if ($t === '') {
            return null;
        }
        foreach (self::OPSI[$field] as $v) {
            $kunci = 'desa::desa.penduduk.'.$field.'_'.Str::lower($v);
            if (in_array($t, [Str::lower($v), self::kunci(__($kunci)), self::kunci(__($kunci, [], 'id'))], true)) {
                return $v;
            }
        }

        return self::ALIAS[$field][$t] ?? null;
    }

    /** "SLTA/Sederajat" → "slta_sederajat" */
    private static function kunci(string $teks): string
    {
        return trim((string) preg_replace('/[^a-z0-9]+/', '_', Str::lower(Str::ascii($teks))), '_');
    }

    /** Common spellings in village spreadsheets (Prodeskel/SIAK exports). */
    private const ALIAS = [
        'jenis_kelamin' => ['laki_laki' => 'L', 'lk' => 'L', 'pria' => 'L', 'male' => 'L', 'm' => 'L', 'perempuan' => 'P', 'pr' => 'P', 'wanita' => 'P', 'female' => 'P', 'f' => 'P'],
        'agama' => ['budha' => 'buddha', 'protestan' => 'kristen', 'kristen_protestan' => 'kristen', 'katholik' => 'katolik', 'khonghucu' => 'konghucu', 'kepercayaan_terhadap_tuhan_yme' => 'kepercayaan'],
        'pendidikan' => ['tidak_belum_sekolah' => 'tidak_sekolah', 'belum_sekolah' => 'tidak_sekolah', 'tamat_sd_sederajat' => 'sd', 'sd_sederajat' => 'sd', 'sltp_sederajat' => 'smp', 'sltp' => 'smp',
            'slta_sederajat' => 'sma', 'slta' => 'sma', 'smk' => 'sma', 'diploma_i_ii' => 'd1_d2', 'akademi_diploma_iii_s_muda' => 'd3', 'diploma_iv_strata_i' => 's1_d4', 's1' => 's1_d4', 'strata_ii' => 's2', 'strata_iii' => 's3'],
        'pekerjaan' => ['belum_tidak_bekerja' => 'belum_bekerja', 'tidak_bekerja' => 'belum_bekerja', 'pelajar_mahasiswa' => 'pelajar', 'mahasiswa' => 'pelajar', 'ibu_rumah_tangga' => 'mengurus_rumah_tangga',
            'petani_pekebun' => 'petani', 'pekebun' => 'petani', 'buruh_harian_lepas' => 'buruh_harian', 'pegawai_negeri_sipil' => 'pns', 'asn' => 'pns', 'tni' => 'tni_polri', 'polri' => 'tni_polri',
            'karyawan' => 'karyawan_swasta', 'perdagangan' => 'pedagang'],
        'status_perkawinan' => ['belum_menikah' => 'belum_kawin', 'menikah' => 'kawin', 'cerai' => 'cerai_hidup', 'janda_duda' => 'cerai_mati'],
        'status' => ['aktif' => 'hidup', 'mati' => 'meninggal', 'wafat' => 'meninggal', 'pindah_keluar' => 'pindah'],
    ];

    protected static function booted(): void
    {
        static::saving(function (self $p) {
            $p->nik = self::digit($p->nik);
            $p->nik_hash = self::hash($p->nik);
            $kk = self::digit($p->no_kk);
            $p->no_kk = $kk !== '' ? $kk : null;
            $p->kk_hash = $kk !== '' ? self::hash($kk) : null;
        });
    }
}

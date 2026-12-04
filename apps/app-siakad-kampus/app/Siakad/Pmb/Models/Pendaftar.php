<?php

declare(strict_types=1);

namespace App\Siakad\Pmb\Models;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Online applicant of a PMB wave. Staff verify, then accept (into the first
 * or second choice) or refuse; an accepted applicant becomes a student.
 *
 * @property int $id
 * @property string $nomor
 * @property int $gelombang_id
 * @property string $nama
 * @property string|null $email
 * @property string $telepon
 * @property string|null $nik
 * @property string|null $jenis_kelamin
 * @property string|null $tempat_lahir
 * @property Carbon $tanggal_lahir
 * @property string|null $alamat
 * @property string|null $nama_ibu
 * @property string|null $asal_sekolah
 * @property int|null $tahun_lulus
 * @property int $prodi1_id
 * @property int|null $prodi2_id
 * @property string $kelas_program
 * @property string|null $berkas_foto
 * @property string|null $berkas_ijazah
 * @property string $status
 * @property int|null $prodi_diterima_id
 * @property string|null $catatan
 * @property Carbon|null $keputusan_at
 * @property int|null $mahasiswa_id
 * @property Carbon|null $created_at
 * @property-read Gelombang|null $gelombang
 * @property-read Prodi|null $prodi1
 * @property-read Prodi|null $prodi2
 * @property-read Prodi|null $prodiDiterima
 * @property-read Mahasiswa|null $mahasiswa
 */
class Pendaftar extends Model
{
    use Auditable, HasDataScope;

    public const BARU = 'baru';

    public const DIVERIFIKASI = 'diverifikasi';

    public const DITERIMA = 'diterima';

    public const DITOLAK = 'ditolak';

    public const STATUS = [self::BARU, self::DIVERIFIKASI, self::DITERIMA, self::DITOLAK];

    public const BERKAS = ['berkas_foto', 'berkas_ijazah'];

    public const DISK = 'local';

    protected $table = 'sia_pmb_pendaftar';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date', 'keputusan_at' => 'datetime', 'tahun_lulus' => 'integer'];
    }

    protected static function booted(): void
    {
        static::deleted(function (self $p) {
            foreach (self::BERKAS as $key) {
                if ($p->{$key}) {
                    Storage::disk(self::DISK)->delete((string) $p->{$key});
                }
            }
        });
    }

    /** Programs: first choice decides who may see the application (kaprodi). */
    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi1_id'];
    }

    /** @return BelongsTo<Gelombang, $this> */
    public function gelombang(): BelongsTo
    {
        return $this->belongsTo(Gelombang::class);
    }

    /** @return BelongsTo<Prodi, $this> */
    public function prodi1(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi1_id')->withoutGlobalScopes();
    }

    /** @return BelongsTo<Prodi, $this> */
    public function prodi2(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi2_id')->withoutGlobalScopes();
    }

    /** @return BelongsTo<Prodi, $this> */
    public function prodiDiterima(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_diterima_id')->withoutGlobalScopes();
    }

    /** @return BelongsTo<Mahasiswa, $this> */
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class)->withoutGlobalScopes();
    }

    /** "PMB2027-0001": intake year + running number within that year. */
    public static function nomorBaru(int $angkatan): string
    {
        $prefix = 'PMB'.$angkatan.'-';
        $last = self::withoutDataScope()->where('nomor', 'like', $prefix.'%')->orderByDesc('nomor')->value('nomor');
        $n = $last !== null ? (int) substr((string) $last, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}

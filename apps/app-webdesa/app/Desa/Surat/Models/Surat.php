<?php

declare(strict_types=1);

namespace App\Desa\Surat\Models;

use App\Desa\Penduduk\Models\Penduduk;
use App\Models\User;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A letter: requested online or made at the counter; tracked with a public code, verified through the QR code
 * (spec 50 §10). Files (attachments, PDF) live on the private disk.
 *
 * @property int $id
 * @property string $kode
 * @property string $kode_verifikasi
 * @property int $jenis_id
 * @property int $penduduk_id
 * @property string $sumber
 * @property string $status
 * @property array<string, mixed>|null $isian
 * @property list<string>|null $lampiran
 * @property string|null $email
 * @property string|null $telepon
 * @property string|null $nomor
 * @property int|null $tahun
 * @property int|null $urut
 * @property Carbon|null $tanggal_surat
 * @property array{nama: string, jabatan: string, nip: string|null, tanda_tangan?: string|null}|null $penandatangan
 * @property string|null $berkas
 * @property string|null $alasan_tolak
 * @property int|null $petugas_id
 * @property Carbon|null $selesai_at
 * @property Carbon $created_at
 * @property-read JenisSurat $jenis
 * @property-read Penduduk $penduduk
 * @property-read User|null $petugas
 */
class Surat extends Model
{
    use Auditable;

    public const DISK = 'local';

    public const DIAJUKAN = 'diajukan';

    public const DIPROSES = 'diproses';

    public const MENUNGGU_TTD = 'menunggu_ttd';

    public const SELESAI = 'selesai';

    public const DITOLAK = 'ditolak';

    public const STATUS = [self::DIAJUKAN, self::DIPROSES, self::MENUNGGU_TTD, self::SELESAI, self::DITOLAK];

    public const WARNA = [self::DIAJUKAN => 'info', self::DIPROSES => 'warning', self::MENUNGGU_TTD => 'primary', self::SELESAI => 'success', self::DITOLAK => 'danger'];

    protected $table = 'desa_surat';

    protected $guarded = ['id'];

    protected $hidden = ['email', 'telepon'];

    protected function casts(): array
    {
        return ['isian' => 'array', 'lampiran' => 'array', 'penandatangan' => 'array', 'tanggal_surat' => 'date', 'selesai_at' => 'datetime',
            'tahun' => 'integer', 'urut' => 'integer', 'jenis_id' => 'integer', 'penduduk_id' => 'integer'];
    }

    /** @return BelongsTo<JenisSurat, $this> */
    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisSurat::class, 'jenis_id');
    }

    /** @return BelongsTo<Penduduk, $this> */
    public function penduduk(): BelongsTo
    {
        return $this->belongsTo(Penduduk::class);
    }

    /** @return BelongsTo<User, $this> */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    /** @param  Builder<self>  $query */
    public function scopeTerbuka(Builder $query): void
    {
        $query->whereIn('status', [self::DIAJUKAN, self::DIPROSES, self::MENUNGGU_TTD]);
    }

    public function statusLabel(): string
    {
        return __('desa::desa.surat.status_'.$this->status);
    }

    public function selesai(): bool
    {
        return $this->status === self::SELESAI && $this->berkas !== null;
    }

    /** Public tracking code: 10 characters without look-alikes (0/O, 1/I). */
    public static function kodeBaru(): string
    {
        do {
            $kode = collect(range(1, 10))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
        } while (self::query()->where('kode', $kode)->exists());

        return $kode;
    }

    /** "Siti Aminah" → "Siti A*****" for public checks. */
    public static function namaSamar(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama)) ?: [];

        return implode(' ', array_map(fn ($k, $i) => $i === 0 ? $k : mb_substr($k, 0, 1).str_repeat('*', max(1, mb_strlen($k) - 1)), $kata, array_keys($kata)));
    }

    protected static function booted(): void
    {
        static::creating(function (self $s) {
            $s->kode ??= self::kodeBaru();
            $s->kode_verifikasi ??= Str::random(32);
        });
        static::deleted(function (self $s) {
            $disk = Storage::disk(self::DISK);
            foreach ([$s->berkas, ...($s->lampiran ?? [])] as $path) {
                if (is_string($path) && $path !== '') {
                    $disk->delete($path);
                }
            }
        });
    }
}

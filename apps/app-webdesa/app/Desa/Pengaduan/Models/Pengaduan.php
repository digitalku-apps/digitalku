<?php

declare(strict_types=1);

namespace App\Desa\Pengaduan\Models;

use App\Desa\Support\Kode;
use App\Models\User;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A complaint from the public (spec 50 §11): tracked with a ticket code; listed publicly only when the reporter
 * agreed, staff have picked it up and the setting allows it — with a masked name and never the contact details.
 *
 * @property int $id
 * @property string $kode
 * @property string $nama
 * @property string|null $telepon
 * @property string|null $email
 * @property string $kategori
 * @property string $judul
 * @property string $isi
 * @property list<string>|null $foto
 * @property bool $publik
 * @property string $status
 * @property string|null $tanggapan
 * @property Carbon|null $ditanggapi_at
 * @property int|null $petugas_id
 * @property Carbon $created_at
 * @property-read User|null $petugas
 */
class Pengaduan extends Model
{
    use Auditable;

    public const DISK = 'local';

    public const BARU = 'baru';

    public const DIPROSES = 'diproses';

    public const SELESAI = 'selesai';

    public const DITOLAK = 'ditolak';

    public const STATUS = [self::BARU, self::DIPROSES, self::SELESAI, self::DITOLAK];

    public const WARNA = [self::BARU => 'info', self::DIPROSES => 'warning', self::SELESAI => 'success', self::DITOLAK => 'danger'];

    public const KATEGORI = ['infrastruktur', 'pelayanan', 'keamanan', 'sosial', 'lainnya'];

    protected $table = 'desa_pengaduan';

    protected $guarded = ['id'];

    protected $hidden = ['email', 'telepon'];

    protected function casts(): array
    {
        return ['foto' => 'array', 'publik' => 'boolean', 'ditanggapi_at' => 'datetime'];
    }

    /** Contact details stay out of the audit log. */
    protected function auditOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logExcept(['created_at', 'updated_at', 'email', 'telepon'])->logOnlyDirty()->dontLogEmptyChanges();
    }

    /** @return BelongsTo<User, $this> */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    /** @param  Builder<self>  $query  shown on the public list: agreed by the reporter and picked up by staff */
    public function scopePublik(Builder $query): void
    {
        $query->where('publik', true)->whereIn('status', [self::DIPROSES, self::SELESAI]);
    }

    public function statusLabel(): string
    {
        return __('desa::desa.pengaduan.status_'.$this->status);
    }

    public function kategoriLabel(): string
    {
        return __('desa::desa.pengaduan.kategori_'.$this->kategori);
    }

    /** @return array<string, string> */
    public static function kategoriOptions(): array
    {
        return collect(self::KATEGORI)->mapWithKeys(fn ($k) => [$k => __('desa::desa.pengaduan.kategori_'.$k)])->all();
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return collect(self::STATUS)->mapWithKeys(fn ($s) => [$s => __('desa::desa.pengaduan.status_'.$s)])->all();
    }

    protected static function booted(): void
    {
        static::creating(function (self $p) {
            $p->kode ??= Kode::baru(fn (string $k) => self::query()->where('kode', $k)->exists());
        });
        static::deleted(function (self $p) {
            foreach ($p->foto ?? [] as $path) {
                if ($path !== '') {
                    Storage::disk(self::DISK)->delete($path);
                }
            }
        });
    }
}

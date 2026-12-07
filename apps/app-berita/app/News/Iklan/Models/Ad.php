<?php

declare(strict_types=1);

namespace App\News\Iklan\Models;

use App\News\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nama
 * @property string $slot
 * @property string $tipe
 * @property string|null $gambar
 * @property string|null $gambar_mobile
 * @property string|null $tautan
 * @property bool $tab_baru
 * @property string|null $kode
 * @property Carbon|null $mulai_at
 * @property Carbon|null $selesai_at
 * @property int $prioritas
 * @property bool $aktif
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Ad extends Model
{
    public const DISK = 'public';

    /** Fixed slots known to every theme (spec 40 §8). */
    public const SLOT = ['header', 'sidebar', 'dalam_artikel', 'bawah_artikel', 'beranda_tengah', 'sticky_bawah'];

    public const GAMBAR = 'gambar';

    /** Raw HTML/JS: only a super-admin may create or change it, since it can carry scripts. */
    public const KODE = 'kode';

    protected $table = 'news_ads';

    protected $fillable = ['nama', 'slot', 'tipe', 'gambar', 'gambar_mobile', 'tautan', 'tab_baru', 'kode', 'mulai_at', 'selesai_at', 'prioritas', 'aktif'];

    protected function casts(): array
    {
        return ['tab_baru' => 'boolean', 'aktif' => 'boolean', 'mulai_at' => 'datetime', 'selesai_at' => 'datetime', 'prioritas' => 'integer'];
    }

    /**
     * Active and inside its period.
     *
     * @param  Builder<Ad>  $query
     */
    public function scopeTayang(Builder $query): void
    {
        $query->where('aktif', true)
            ->where(fn ($q) => $q->whereNull('mulai_at')->orWhere('mulai_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('selesai_at')->orWhere('selesai_at', '>=', now()));
    }

    /** aktif | terjadwal | berakhir | nonaktif */
    public function statusTampil(): string
    {
        return match (true) {
            ! $this->aktif => 'nonaktif',
            $this->mulai_at !== null && $this->mulai_at->isFuture() => 'terjadwal',
            $this->selesai_at !== null && $this->selesai_at->isPast() => 'berakhir',
            default => 'aktif',
        };
    }

    protected static function booted(): void
    {
        static::deleted(function (self $a) {
            Media::delete($a->gambar, self::DISK);
            Media::delete($a->gambar_mobile, self::DISK);
        });
    }

    /** @return HasMany<AdStat, $this> */
    public function stats(): HasMany
    {
        return $this->hasMany(AdStat::class);
    }

    public function gambarUrl(): ?string
    {
        return Media::url($this->gambar, self::DISK);
    }

    public function gambarMobileUrl(): ?string
    {
        return Media::url($this->gambar_mobile, self::DISK);
    }
}

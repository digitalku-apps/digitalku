<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Models;

use App\Desa\Support\Media;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Announcement shown between its start and end date; pinned ones head the home page (spec 50 §5).
 *
 * @property int $id
 * @property string $judul
 * @property string|null $isi
 * @property Carbon $mulai
 * @property Carbon|null $selesai
 * @property bool $disematkan
 * @property string|null $lampiran
 */
class Pengumuman extends Model
{
    use Auditable;

    public const DISK = 'public';

    protected $table = 'desa_pengumuman';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['mulai' => 'date', 'selesai' => 'date', 'disematkan' => 'boolean'];
    }

    /**
     * Shown today (dates in the site's timezone).
     *
     * @param  Builder<self>  $query
     */
    public function scopeTayang(Builder $query, ?string $hariIni = null): void
    {
        $hariIni ??= now(self::zona())->toDateString();
        $query->whereDate('mulai', '<=', $hariIni)->where(fn ($q) => $q->whereNull('selesai')->orWhereDate('selesai', '>=', $hariIni));
    }

    public function tayang(): bool
    {
        $hariIni = now(self::zona())->toDateString();

        return $this->mulai->toDateString() <= $hariIni && ($this->selesai === null || $this->selesai->toDateString() >= $hariIni);
    }

    public function lampiranUrl(): ?string
    {
        return Media::url($this->lampiran, self::DISK);
    }

    public static function zona(): string
    {
        return (string) setting('general.regional.timezone', config('app.timezone'));
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $p) => Media::delete($p->lampiran, self::DISK));
    }
}

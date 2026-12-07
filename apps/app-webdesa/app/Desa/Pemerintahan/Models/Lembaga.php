<?php

declare(strict_types=1);

namespace App\Desa\Pemerintahan\Models;

use App\Desa\Support\Media;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Village institution: BPD, LPM, PKK, Karang Taruna, … (spec 50 §4).
 *
 * @property int $id
 * @property string $nama
 * @property string|null $singkatan
 * @property string $slug
 * @property string|null $deskripsi
 * @property string|null $logo
 * @property int $urutan
 * @property bool $aktif
 */
class Lembaga extends Model
{
    use Auditable;

    public const DISK = 'public';

    protected $table = 'desa_lembaga';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'urutan' => 'integer'];
    }

    /** @return HasMany<Pengurus, $this> */
    public function pengurus(): HasMany
    {
        return $this->hasMany(Pengurus::class)->orderBy('urutan')->orderBy('id');
    }

    /** @param  Builder<self>  $query */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    public function logoUrl(): ?string
    {
        return Media::url($this->logo, self::DISK);
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return self::query()->orderBy('urutan')->orderBy('nama')->pluck('nama', 'id')->all();
    }

    protected static function booted(): void
    {
        // Board members go with the institution (FK cascade), so remove their photos first.
        static::deleting(fn (self $l) => $l->pengurus()->get()->each(fn (Pengurus $p) => Media::delete($p->foto, Pengurus::DISK)));
        static::deleted(fn (self $l) => Media::delete($l->logo, self::DISK));
    }
}

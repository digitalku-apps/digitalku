<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Models;

use App\Desa\Support\Media;
use App\Models\User;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Village news item (spec 50 §5). "Scheduled" is not a stored status: a published item with
 * diterbitkan_at in the future goes live by itself.
 *
 * @property int $id
 * @property string $judul
 * @property string $slug
 * @property string|null $ringkasan
 * @property string|null $isi
 * @property string|null $gambar
 * @property string|null $gambar_keterangan
 * @property int|null $kategori_id
 * @property int|null $penulis_id
 * @property string $status
 * @property Carbon|null $diterbitkan_at
 * @property Carbon|null $updated_at
 * @property-read Kategori|null $kategori
 * @property-read User|null $penulis
 */
class Kabar extends Model
{
    use Auditable;

    public const DISK = 'public';

    public const DRAF = 'draf';

    public const TERBIT = 'terbit';

    protected $table = 'desa_kabar';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['diterbitkan_at' => 'datetime', 'kategori_id' => 'integer', 'penulis_id' => 'integer'];
    }

    /** @return BelongsTo<Kategori, $this> */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    /** @return BelongsTo<User, $this> */
    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penulis_id');
    }

    /** @return HasMany<SlugLama, $this> */
    public function slugLama(): HasMany
    {
        return $this->hasMany(SlugLama::class);
    }

    /**
     * Live on the site: published and the publication time has come.
     *
     * @param  Builder<self>  $query
     */
    public function scopeTayang(Builder $query): void
    {
        $query->where('status', self::TERBIT)->where('diterbitkan_at', '<=', now());
    }

    public function terjadwal(): bool
    {
        return $this->status === self::TERBIT && $this->diterbitkan_at?->isFuture() === true;
    }

    public function statusTampil(): string
    {
        return $this->terjadwal() ? 'terjadwal' : $this->status;
    }

    public function gambarUrl(): ?string
    {
        return Media::url($this->gambar, self::DISK);
    }

    protected static function booted(): void
    {
        // A changed slug is remembered so old links still lead here.
        static::updating(function (self $k) {
            if ($k->isDirty('slug') && is_string($old = $k->getOriginal('slug')) && $old !== '') {
                SlugLama::query()->updateOrCreate(['slug' => $old], ['kabar_id' => $k->id]);
                SlugLama::query()->where('slug', $k->slug)->delete();
            }
        });
        static::deleted(fn (self $k) => Media::delete($k->gambar, self::DISK));
    }
}

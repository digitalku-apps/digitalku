<?php

declare(strict_types=1);

namespace App\Desa\Potensi\Models;

use App\Desa\Support\Galeri;
use App\Desa\Support\Media;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Village potential: tourism spot, farm produce, crafts, … (spec 50 §6).
 *
 * @property int $id
 * @property int|null $kategori_id
 * @property string $judul
 * @property string $slug
 * @property string|null $ringkasan
 * @property string|null $isi
 * @property string|null $gambar
 * @property list<array{url: string, keterangan: string|null}>|null $galeri
 * @property string|null $lokasi
 * @property string|null $peta_url
 * @property int $urutan
 * @property bool $aktif
 * @property-read KategoriPotensi|null $kategori
 */
class Potensi extends Model
{
    use Auditable;

    public const DISK = 'public';

    protected $table = 'desa_potensi';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['galeri' => 'array', 'aktif' => 'boolean', 'urutan' => 'integer', 'kategori_id' => 'integer'];
    }

    /** @return BelongsTo<KategoriPotensi, $this> */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriPotensi::class, 'kategori_id');
    }

    /** @param  Builder<self>  $query */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    public function gambarUrl(): ?string
    {
        return Media::url($this->gambar, self::DISK) ?? Galeri::tampil($this->galeri, self::DISK)[0]['url'] ?? null;
    }

    protected static function booted(): void
    {
        static::deleted(function (self $p) {
            Media::delete($p->gambar, self::DISK);
            Galeri::hapus($p->galeri, self::DISK);
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Desa\Potensi\Models;

use App\Desa\Support\Media;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Product of a local business.
 *
 * @property int $id
 * @property int $umkm_id
 * @property string $nama
 * @property float|null $harga
 * @property string|null $satuan
 * @property string|null $deskripsi
 * @property string|null $foto
 * @property int $urutan
 * @property-read Umkm $umkm
 */
class Produk extends Model
{
    use Auditable;

    public const DISK = 'public';

    protected $table = 'desa_umkm_produk';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['harga' => 'float', 'urutan' => 'integer', 'umkm_id' => 'integer'];
    }

    /** @return BelongsTo<Umkm, $this> */
    public function umkm(): BelongsTo
    {
        return $this->belongsTo(Umkm::class);
    }

    public function fotoUrl(): ?string
    {
        return Media::url($this->foto, self::DISK);
    }

    public function hargaLabel(): ?string
    {
        return $this->harga !== null ? 'Rp '.number_format($this->harga, 0, ',', '.').($this->satuan ? ' / '.$this->satuan : '') : null;
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $p) => Media::delete($p->foto, self::DISK));
    }
}

<?php

declare(strict_types=1);

namespace App\Desa\Potensi\Models;

use App\Desa\Support\Media;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Local business with its products; buyers order over WhatsApp, no checkout (spec 50 §6).
 *
 * @property int $id
 * @property string $nama
 * @property string $slug
 * @property string|null $pemilik
 * @property string $kategori
 * @property string|null $deskripsi
 * @property string|null $foto
 * @property string|null $whatsapp
 * @property string|null $alamat
 * @property bool $aktif
 */
class Umkm extends Model
{
    use Auditable;

    public const DISK = 'public';

    public const KATEGORI = ['kuliner', 'kerajinan', 'pertanian', 'fashion', 'jasa', 'lainnya'];

    protected $table = 'desa_umkm';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    /** @return HasMany<Produk, $this> */
    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class)->orderBy('urutan')->orderBy('id');
    }

    /** @param  Builder<self>  $query */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    public function fotoUrl(): ?string
    {
        return Media::url($this->foto, self::DISK);
    }

    /** "0812-3456 789" → "628123456789" for wa.me links. */
    public static function nomorWa(?string $nomor): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $nomor) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return strlen($digits) >= 9 ? $digits : null;
    }

    public function waUrl(?string $pesan = null): ?string
    {
        $nomor = self::nomorWa($this->whatsapp);

        return $nomor !== null ? 'https://wa.me/'.$nomor.($pesan !== null ? '?text='.rawurlencode($pesan) : '') : null;
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return self::query()->orderBy('nama')->pluck('nama', 'id')->all();
    }

    protected static function booted(): void
    {
        static::deleting(fn (self $u) => $u->produk()->get()->each(fn (Produk $p) => Media::delete($p->foto, Produk::DISK)));
        static::deleted(fn (self $u) => Media::delete($u->foto, self::DISK));
    }
}

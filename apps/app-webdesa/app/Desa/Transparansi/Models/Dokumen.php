<?php

declare(strict_types=1);

namespace App\Desa\Transparansi\Models;

use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Public document (village regulation, decree, plan, report) kept on the private disk and served
 * through a counting download route (spec 50 §8).
 *
 * @property int $id
 * @property string $judul
 * @property string $slug
 * @property string $kategori
 * @property int|null $tahun
 * @property string|null $nomor
 * @property Carbon|null $tanggal_terbit
 * @property string|null $deskripsi
 * @property string $berkas
 * @property int|null $ukuran
 * @property int $unduhan
 * @property bool $aktif
 */
class Dokumen extends Model
{
    use Auditable;

    public const DISK = 'local';

    public const KATEGORI = ['perdes', 'perkades', 'rpjmdes', 'rkpdes', 'apbdes', 'lppd', 'sk', 'lainnya'];

    protected $table = 'desa_dokumen';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tahun' => 'integer', 'tanggal_terbit' => 'date', 'ukuran' => 'integer', 'unduhan' => 'integer', 'aktif' => 'boolean'];
    }

    /** @param  Builder<self>  $query */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    /** @return array<string, string> */
    public static function kategoriOptions(): array
    {
        return collect(self::KATEGORI)->mapWithKeys(fn ($k) => [$k => __('desa::desa.dokumen.kategori_'.$k)])->all();
    }

    public function kategoriLabel(): string
    {
        return __('desa::desa.dokumen.kategori_'.$this->kategori);
    }

    public function ukuranLabel(): ?string
    {
        if ($this->ukuran === null) {
            return null;
        }

        return $this->ukuran >= 1048576 ? number_format($this->ukuran / 1048576, 1, ',', '.').' MB' : max(1, (int) round($this->ukuran / 1024)).' KB';
    }

    protected static function booted(): void
    {
        static::saving(function (self $d) {
            if ($d->isDirty('berkas')) {
                $disk = Storage::disk(self::DISK);
                $d->ukuran = $disk->exists($d->berkas) ? $disk->size($d->berkas) : null;
            }
        });
        static::updated(function (self $d) {
            $lama = $d->getOriginal('berkas');
            if ($d->wasChanged('berkas') && is_string($lama) && $lama !== '') {
                Storage::disk(self::DISK)->delete($lama);
            }
        });
        static::deleted(fn (self $d) => Storage::disk(self::DISK)->delete($d->berkas));
    }
}

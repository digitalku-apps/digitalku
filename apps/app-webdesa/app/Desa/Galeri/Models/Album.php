<?php

declare(strict_types=1);

namespace App\Desa\Galeri\Models;

use App\Desa\Support\Galeri;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Photo album of a village activity (spec 50 §7). The first photo is the cover.
 *
 * @property int $id
 * @property string $judul
 * @property string $slug
 * @property string|null $deskripsi
 * @property Carbon|null $tanggal
 * @property list<array{url: string, keterangan: string|null}>|null $foto
 * @property bool $aktif
 */
class Album extends Model
{
    use Auditable;

    public const DISK = 'public';

    protected $table = 'desa_album';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['foto' => 'array', 'tanggal' => 'date', 'aktif' => 'boolean'];
    }

    /** @param  Builder<self>  $query */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    public function sampul(): ?string
    {
        return Galeri::tampil($this->foto, self::DISK)[0]['url'] ?? null;
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $a) => Galeri::hapus($a->foto, self::DISK));
    }
}

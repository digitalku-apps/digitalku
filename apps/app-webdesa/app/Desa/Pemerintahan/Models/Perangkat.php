<?php

declare(strict_types=1);

namespace App\Desa\Pemerintahan\Models;

use App\Desa\Support\Media;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Village official (spec 50 §4). Exactly one active official may be marked as the village head;
 * letters are signed in that name.
 *
 * @property int $id
 * @property string $nama
 * @property string $jabatan
 * @property string|null $foto
 * @property string|null $tanda_tangan
 * @property string|null $nip
 * @property string|null $pendidikan
 * @property Carbon|null $mulai_jabatan
 * @property Carbon|null $selesai_jabatan
 * @property bool $kepala_desa
 * @property int $urutan
 * @property bool $aktif
 */
class Perangkat extends Model
{
    use Auditable;

    public const DISK = 'public';

    /** Signature images stay off the public disk. */
    public const DISK_PRIVAT = 'local';

    protected $table = 'desa_perangkat';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['mulai_jabatan' => 'date', 'selesai_jabatan' => 'date', 'kepala_desa' => 'boolean', 'aktif' => 'boolean', 'urutan' => 'integer'];
    }

    /** @param  Builder<self>  $query */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    public static function kepalaDesa(): ?self
    {
        return self::query()->aktif()->where('kepala_desa', true)->first();
    }

    public function fotoUrl(): ?string
    {
        return Media::url($this->foto, self::DISK);
    }

    protected static function booted(): void
    {
        // Marking a new village head unmarks the previous one.
        static::saved(function (self $p) {
            if ($p->kepala_desa && ($p->wasChanged('kepala_desa') || $p->wasRecentlyCreated)) {
                self::query()->whereKeyNot($p->id)->where('kepala_desa', true)->update(['kepala_desa' => false]);
            }
        });
        static::deleted(function (self $p) {
            Media::delete($p->foto, self::DISK);
            if (filled($p->tanda_tangan)) {
                Storage::disk(self::DISK_PRIVAT)->delete((string) $p->tanda_tangan);
            }
        });
    }
}

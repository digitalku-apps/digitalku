<?php

declare(strict_types=1);

namespace App\Siakad\Wisuda\Models;

use App\Siakad\Support\BlocksDeletion;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Graduation period: students register from "daftar_mulai" to "daftar_selesai" (inclusive).
 *
 * @property int $id
 * @property string $nama
 * @property Carbon|null $tanggal
 * @property string|null $tempat
 * @property Carbon $daftar_mulai
 * @property Carbon $daftar_selesai
 * @property string|null $keterangan
 * @property bool $aktif
 */
class Periode extends Model implements BlocksDeletion
{
    use Auditable;

    protected $table = 'sia_wisuda_periode';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'daftar_mulai' => 'date', 'daftar_selesai' => 'date', 'aktif' => 'boolean'];
    }

    /** @return HasMany<Peserta, $this> */
    public function peserta(): HasMany
    {
        return $this->hasMany(Peserta::class);
    }

    /** @param  Builder<self>  $query */
    public function scopeBuka(Builder $query): void
    {
        $today = now()->toDateString();
        $query->where('aktif', true)->whereDate('daftar_mulai', '<=', $today)->whereDate('daftar_selesai', '>=', $today)->orderBy('daftar_selesai');
    }

    public static function terbuka(): ?self
    {
        return self::query()->buka()->first();
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return self::query()->orderByDesc('daftar_mulai')->pluck('nama', 'id')->all();
    }

    public function deletionBlocker(): ?string
    {
        return $this->peserta()->withoutGlobalScopes()->exists() ? __('siakad::siakad.wisuda.periode_in_use') : null;
    }
}

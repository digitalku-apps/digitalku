<?php

declare(strict_types=1);

namespace App\Siakad\Pmb\Models;

use App\Siakad\Support\BlocksDeletion;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Admission wave: applications are open from "mulai" to "selesai" (inclusive).
 *
 * @property int $id
 * @property string $nama
 * @property int $angkatan
 * @property Carbon $mulai
 * @property Carbon $selesai
 * @property string|null $biaya
 * @property string|null $keterangan
 * @property bool $aktif
 */
class Gelombang extends Model implements BlocksDeletion
{
    use Auditable;

    protected $table = 'sia_pmb_gelombang';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['mulai' => 'date', 'selesai' => 'date', 'aktif' => 'boolean', 'angkatan' => 'integer'];
    }

    /** @return HasMany<Pendaftar, $this> */
    public function pendaftar(): HasMany
    {
        return $this->hasMany(Pendaftar::class);
    }

    /** @param  Builder<self>  $query */
    public function scopeBuka(Builder $query): void
    {
        $today = now()->toDateString();
        $query->where('aktif', true)->whereDate('mulai', '<=', $today)->whereDate('selesai', '>=', $today)->orderBy('selesai');
    }

    public static function terbuka(): ?self
    {
        return self::query()->buka()->first();
    }

    public function deletionBlocker(): ?string
    {
        return $this->pendaftar()->withoutGlobalScopes()->exists() ? __('siakad::siakad.pmb.gelombang_in_use') : null;
    }
}

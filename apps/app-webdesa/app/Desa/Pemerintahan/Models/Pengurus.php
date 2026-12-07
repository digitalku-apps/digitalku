<?php

declare(strict_types=1);

namespace App\Desa\Pemerintahan\Models;

use App\Desa\Support\Media;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Board member of a village institution.
 *
 * @property int $id
 * @property int $lembaga_id
 * @property string $nama
 * @property string $jabatan
 * @property string|null $foto
 * @property int $urutan
 * @property-read Lembaga $lembaga
 */
class Pengurus extends Model
{
    use Auditable;

    public const DISK = 'public';

    protected $table = 'desa_lembaga_pengurus';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['urutan' => 'integer', 'lembaga_id' => 'integer'];
    }

    /** @return BelongsTo<Lembaga, $this> */
    public function lembaga(): BelongsTo
    {
        return $this->belongsTo(Lembaga::class);
    }

    public function fotoUrl(): ?string
    {
        return Media::url($this->foto, self::DISK);
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $p) => Media::delete($p->foto, self::DISK));
    }
}

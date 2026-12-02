<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Models;

use App\Siakad\Akademik\Models\Prodi;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Fee rate per program + intake year (+ UKT group) (spec 20 §10).
 * Empty intake year / group = applies to all; the most specific match wins.
 *
 * @property int $id
 * @property int $prodi_id
 * @property int|null $angkatan
 * @property string|null $kelompok_ukt
 * @property string $jenis
 * @property string $nama
 * @property string $nominal
 * @property bool $aktif
 * @property-read Prodi|null $prodi
 */
class Tarif extends Model
{
    use Auditable, HasDataScope;

    public const JENIS = ['ukt', 'daftar_ulang', 'praktikum', 'lain'];

    protected $table = 'sia_tarif';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['angkatan' => 'integer', 'aktif' => 'boolean'];
    }

    /** @return array<string, string> */
    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id'];
    }

    /** @return BelongsTo<Prodi, $this> */
    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class)->withoutGlobalScopes();
    }
}

<?php

declare(strict_types=1);

namespace App\Siakad\Tracer\Models;

use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Tracer study answers of one graduate.
 *
 * @property int $id
 * @property int $mahasiswa_id
 * @property int|null $prodi_id
 * @property int|null $user_id
 * @property string $status
 * @property int|null $waktu_tunggu
 * @property string|null $instansi
 * @property string|null $jenis_instansi
 * @property string|null $tingkat
 * @property string|null $jabatan
 * @property string|null $kota
 * @property int|null $kesesuaian
 * @property string|null $pendapatan
 * @property string|null $email
 * @property string|null $telepon
 * @property string|null $saran
 * @property Carbon|null $updated_at
 * @property-read Mahasiswa|null $mahasiswa
 */
class Tracer extends Model
{
    use Auditable, HasDataScope;

    public const STATUS = ['bekerja', 'wiraswasta', 'studi_lanjut', 'mencari_kerja', 'belum_bekerja'];

    /** Statuses that count as "employed or studying" (graduate outcome indicator). */
    public const TERSERAP = ['bekerja', 'wiraswasta', 'studi_lanjut'];

    /** Statuses with a workplace / business. */
    public const BERKARYA = ['bekerja', 'wiraswasta'];

    public const JENIS = ['pemerintah', 'bumn', 'swasta', 'nirlaba', 'sendiri', 'lainnya'];

    public const TINGKAT = ['lokal', 'nasional', 'multinasional'];

    public const PENDAPATAN = ['lt3', '3_5', '5_10', 'gt10'];

    protected $table = 'sia_tracer';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['waktu_tunggu' => 'integer', 'kesesuaian' => 'integer'];
    }

    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id', 'self' => 'user_id'];
    }

    /** @return BelongsTo<Mahasiswa, $this> */
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class)->withoutGlobalScopes();
    }
}

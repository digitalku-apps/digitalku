<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Models;

use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Support\BlocksDeletion;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * @property int $id
 * @property int $fakultas_id
 * @property string $kode
 * @property string $jenjang
 * @property string|null $akreditasi
 * @property Carbon|null $akreditasi_berlaku
 * @property string|null $gelar
 * @property int $sks_lulus
 * @property string $nilai_lulus
 * @property string|null $skala_nilai
 * @property bool $aktif
 */
class Prodi extends Model implements BlocksDeletion
{
    use Auditable, HasDataScope, HasTranslations;

    public const JENJANG = ['D3', 'D4', 'S1', 'S2', 'S3', 'Profesi'];

    protected $table = 'sia_prodi';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['nama'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'akreditasi_berlaku' => 'date', 'sks_lulus' => 'integer'];
    }

    public function dataScopeColumns(): array
    {
        return ['prodi' => 'id', 'fakultas' => 'fakultas_id'];
    }

    /** @return BelongsTo<Fakultas, $this> */
    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class);
    }

    /** "S1 Informatika" */
    public function label(?string $locale = null): string
    {
        return $this->jenjang.' '.$this->getTranslation('nama', $locale ?? app()->getLocale());
    }

    public function deletionBlocker(): ?string
    {
        $used = MataKuliah::withoutDataScope()->where('prodi_id', $this->id)->exists()
            || Kurikulum::withoutDataScope()->where('prodi_id', $this->id)->exists()
            || Mahasiswa::withoutDataScope()->where('prodi_id', $this->id)->exists()
            || Dosen::withoutDataScope()->where('prodi_id', $this->id)->exists();

        return $used ? __('siakad::siakad.prodi.in_use') : null;
    }

    /** @return array<int, string> id → "S1 Informatika", within the user's scope */
    public static function options(): array
    {
        return static::query()->orderBy('kode')->get()->mapWithKeys(fn (self $p) => [$p->id => $p->label()])->all();
    }
}

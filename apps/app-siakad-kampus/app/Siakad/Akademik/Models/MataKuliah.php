<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Models;

use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Support\BlocksDeletion;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\DB;
use Spatie\Translatable\HasTranslations;

/**
 * @property int $id
 * @property-read Pivot|null $pivot  set when loaded through a kurikulum or prasyarat relation
 * @property int $prodi_id
 * @property string $kode
 * @property int $sks_tatap_muka
 * @property int $sks_praktikum
 * @property int $sks_lapangan
 * @property int $sks_simulasi
 * @property int $sks
 * @property string $jenis
 * @property string|null $deskripsi
 * @property bool $aktif
 */
class MataKuliah extends Model implements BlocksDeletion
{
    use Auditable, HasDataScope, HasTranslations;

    public const JENIS = ['wajib', 'pilihan', 'tugas_akhir'];

    protected $table = 'sia_mata_kuliah';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['nama'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'sks' => 'integer', 'sks_tatap_muka' => 'integer', 'sks_praktikum' => 'integer', 'sks_lapangan' => 'integer', 'sks_simulasi' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $mk) {
            $mk->sks = $mk->sks_tatap_muka + $mk->sks_praktikum + $mk->sks_lapangan + $mk->sks_simulasi;
        });
    }

    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id'];
    }

    /** @return BelongsTo<Prodi, $this> */
    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    /** @return BelongsToMany<MataKuliah, $this> */
    public function prasyarat(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'sia_prasyarat', 'mata_kuliah_id', 'prasyarat_id')->withPivot('nilai_minimal');
    }

    /** "IF101 Algoritma (3 SKS)" */
    public function label(?string $locale = null): string
    {
        return $this->kode.' '.$this->getTranslation('nama', $locale ?? app()->getLocale());
    }

    public function deletionBlocker(): ?string
    {
        if (DB::table('sia_kurikulum_mk')->where('mata_kuliah_id', $this->id)->exists()) {
            return __('siakad::siakad.matakuliah.in_use');
        }

        return Kelas::withoutDataScope()->where('mata_kuliah_id', $this->id)->exists() ? __('siakad::siakad.matakuliah.in_use_kelas') : null;
    }

    /** @return array<int, string> id → "IF101 Algoritma", within the user's scope */
    public static function options(?int $prodiId = null, ?int $except = null): array
    {
        return static::query()
            ->when($prodiId !== null, fn ($q) => $q->where('prodi_id', $prodiId))
            ->when($except !== null, fn ($q) => $q->whereKeyNot($except))
            ->orderBy('kode')->get()->mapWithKeys(fn (self $mk) => [$mk->id => $mk->label()])->all();
    }
}

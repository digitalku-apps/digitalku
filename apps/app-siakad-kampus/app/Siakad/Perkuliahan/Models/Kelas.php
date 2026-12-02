<?php

declare(strict_types=1);

namespace App\Siakad\Perkuliahan\Models;

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Krs\Models\KrsDetail;
use App\Siakad\Nilai\Models\Komponen;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Presensi\Models\Pertemuan;
use App\Siakad\Support\BlocksDeletion;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Class of a course in one term (spec 20 §6).
 *
 * @property int $id
 * @property int $semester_id
 * @property int $mata_kuliah_id
 * @property int $prodi_id
 * @property string $nama
 * @property int|null $kuota
 * @property string $bahasa
 * @property Carbon|null $nilai_dikunci_at
 * @property int|null $nilai_dikunci_oleh
 * @property-read Semester|null $semester
 * @property-read MataKuliah|null $mataKuliah
 * @property-read Prodi|null $prodi
 * @property-read Collection<int, Dosen> $dosen
 * @property-read Collection<int, Jadwal> $jadwal
 */
class Kelas extends Model implements BlocksDeletion
{
    use Auditable, HasDataScope;

    protected $table = 'sia_kelas';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['kuota' => 'integer', 'nilai_dikunci_at' => 'datetime'];
    }

    /** @return array<string, string> */
    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id'];
    }

    /** @return BelongsTo<Semester, $this> */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    /** @return BelongsTo<MataKuliah, $this> */
    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<Prodi, $this> */
    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class)->withoutGlobalScopes();
    }

    /** @return BelongsToMany<Dosen, $this> */
    public function dosen(): BelongsToMany
    {
        return $this->belongsToMany(Dosen::class, 'sia_kelas_dosen')->withoutGlobalScopes()
            ->withPivot('rencana_pertemuan')->withTimestamps()->orderBy('sia_dosen.nama');
    }

    /** @return HasMany<Jadwal, $this> */
    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class)->orderBy('hari')->orderBy('jam_mulai');
    }

    /** @return HasMany<KrsDetail, $this> students who took the class (any KRS status) */
    public function peserta(): HasMany
    {
        return $this->hasMany(KrsDetail::class);
    }

    /** @return HasMany<Pertemuan, $this> */
    public function pertemuan(): HasMany
    {
        return $this->hasMany(Pertemuan::class);
    }

    /** @return HasMany<Komponen, $this> */
    public function komponen(): HasMany
    {
        return $this->hasMany(Komponen::class)->orderBy('urutan')->orderBy('id');
    }

    public function nilaiTerkunci(): bool
    {
        return $this->nilai_dikunci_at !== null;
    }

    /** "IF101 Algoritma — A" */
    public function label(?string $locale = null): string
    {
        return trim(($this->mataKuliah?->label($locale) ?? '').' — '.$this->nama);
    }

    public function deletionBlocker(): ?string
    {
        return $this->peserta()->exists() ? __('siakad::siakad.kelas.in_use') : null;
    }
}

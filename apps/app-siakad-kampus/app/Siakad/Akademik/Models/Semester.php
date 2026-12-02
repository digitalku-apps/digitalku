<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Models;

use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Support\BlocksDeletion;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Academic term. Code follows PDDikti: 20251 = 2025/2026 odd, 20252 = even, 20253 = short.
 *
 * @property int $id
 * @property string $kode
 * @property int $tahun
 * @property int $jenis
 * @property Carbon|null $mulai
 * @property Carbon|null $selesai
 * @property Carbon|null $krs_mulai
 * @property Carbon|null $krs_selesai
 * @property Carbon|null $revisi_mulai
 * @property Carbon|null $revisi_selesai
 * @property bool $aktif
 */
class Semester extends Model implements BlocksDeletion
{
    use Auditable;

    public const GANJIL = 1;

    public const GENAP = 2;

    public const PENDEK = 3;

    protected $table = 'sia_semester';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        $dates = array_fill_keys(['mulai', 'selesai', 'krs_mulai', 'krs_selesai', 'revisi_mulai', 'revisi_selesai', 'uts_mulai', 'uas_mulai', 'nilai_batas'], 'date');

        return $dates + ['aktif' => 'boolean', 'tahun' => 'integer', 'jenis' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $s) {
            $s->kode = $s->tahun.$s->jenis;
        });
    }

    public static function active(): ?self
    {
        return static::query()->where('aktif', true)->first();
    }

    /** Make this the only active term. */
    public function activate(): void
    {
        DB::transaction(function () {
            static::query()->whereKeyNot($this->id)->where('aktif', true)->update(['aktif' => false]);
            $this->forceFill(['aktif' => true])->save();
        });
    }

    /** "2025/2026 Ganjil" */
    public function name(?string $locale = null): string
    {
        return $this->tahun.'/'.($this->tahun + 1).' '.__('siakad::siakad.semester.jenis.'.$this->jenis, [], $locale);
    }

    public function deletionBlocker(): ?string
    {
        if ($this->aktif) {
            return __('siakad::siakad.semester.active_delete');
        }

        $used = Mahasiswa::withoutDataScope()->where('semester_masuk_id', $this->id)->exists()
            || Kelas::withoutDataScope()->where('semester_id', $this->id)->exists();

        return $used ? __('siakad::siakad.semester.in_use') : null;
    }

    /** @return array<int, string> id → "2025/2026 Ganjil", newest first */
    public static function options(): array
    {
        return static::query()->orderByDesc('kode')->get()->mapWithKeys(fn (self $s) => [$s->id => $s->name()])->all();
    }
}

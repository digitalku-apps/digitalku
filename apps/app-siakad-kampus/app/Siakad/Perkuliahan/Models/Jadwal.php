<?php

declare(strict_types=1);

namespace App\Siakad\Perkuliahan\Models;

use App\Siakad\Akademik\Models\Ruang;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One weekly slot of a class.
 *
 * @property int $id
 * @property int $kelas_id
 * @property int $hari 1 Monday … 7 Sunday
 * @property string $jam_mulai H:i:s
 * @property string $jam_selesai H:i:s
 * @property int|null $ruang_id
 * @property-read Kelas|null $kelas
 * @property-read Ruang|null $ruang
 */
class Jadwal extends Model
{
    use Auditable;

    public const HARI = [1, 2, 3, 4, 5, 6, 7];

    protected $table = 'sia_jadwal';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['hari' => 'integer'];
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<Ruang, $this> */
    public function ruang(): BelongsTo
    {
        return $this->belongsTo(Ruang::class);
    }

    /** "Senin 07:30–09:10" */
    public function waktu(): string
    {
        return __('siakad::siakad.hari.'.$this->hari).' '.substr($this->jam_mulai, 0, 5).'–'.substr($this->jam_selesai, 0, 5);
    }

    /**
     * Slots in the same term on the same day that overlap the given time.
     *
     * @return Builder<self>
     */
    public static function overlapping(int $semesterId, int $hari, string $mulai, string $selesai): Builder
    {
        return self::query()->with(['kelas.mataKuliah', 'ruang'])
            ->where('hari', $hari)
            ->where('jam_mulai', '<', self::time($selesai))
            ->where('jam_selesai', '>', self::time($mulai))
            ->whereHas('kelas', fn (Builder $q) => $q->withoutGlobalScopes()->where('semester_id', $semesterId));
    }

    /**
     * Clashes for a slot of $kelas: same room or a shared lecturer at the same time,
     * or another slot of the same class.
     *
     * @param  list<int>|null  $dosenIds  lecturers to check (default: the class's lecturers)
     * @return list<string> messages, empty when free
     */
    public static function clashes(Kelas $kelas, int $hari, string $mulai, string $selesai, ?int $ruangId, ?int $ignoreId = null, ?array $dosenIds = null): array
    {
        $messages = [];
        $base = fn () => static::overlapping($kelas->semester_id, $hari, $mulai, $selesai)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId));

        foreach ($base()->where('kelas_id', $kelas->id)->get() as $slot) {
            $messages[] = __('siakad::siakad.jadwal.clash_self', ['waktu' => $slot->waktu()]);
        }

        if ($ruangId !== null) {
            foreach ($base()->where('ruang_id', $ruangId)->where('kelas_id', '!=', $kelas->id)->get() as $slot) {
                $messages[] = __('siakad::siakad.jadwal.clash_ruang', ['ruang' => $slot->ruang?->kode, 'kelas' => $slot->kelas?->label(), 'waktu' => $slot->waktu()]);
            }
        }

        $dosenIds ??= $kelas->dosen()->pluck('sia_dosen.id')->map(fn ($id) => (int) $id)->all();
        if ($dosenIds !== []) {
            $slots = $base()->where('kelas_id', '!=', $kelas->id)
                ->whereIn('kelas_id', fn ($q) => $q->select('kelas_id')->from('sia_kelas_dosen')->whereIn('dosen_id', $dosenIds))
                ->get();
            foreach ($slots as $slot) {
                $messages[] = __('siakad::siakad.jadwal.clash_dosen', ['kelas' => $slot->kelas?->label(), 'waktu' => $slot->waktu()]);
            }
        }

        return $messages;
    }

    /**
     * Slots for the timetable / print view, within the user's program scope.
     *
     * @param  array<string, string>  $filters  semester, prodi, dosen, ruang (ids; empty = all)
     * @return Collection<int, self>
     */
    public static function forTimetable(array $filters): Collection
    {
        $semester = (int) ($filters['semester'] ?? 0);
        if ($semester === 0) {
            return new Collection;
        }

        return self::query()->with(['kelas.mataKuliah', 'kelas.dosen', 'kelas.prodi', 'ruang'])
            ->whereIn('kelas_id', Kelas::query()->select('id')->where('semester_id', $semester)
                ->when(($filters['prodi'] ?? '') !== '', fn ($q) => $q->where('prodi_id', (int) $filters['prodi']))
                ->when(($filters['dosen'] ?? '') !== '', fn ($q) => $q->whereHas('dosen', fn ($d) => $d->whereKey((int) $filters['dosen']))))
            ->when(($filters['ruang'] ?? '') !== '', fn ($q) => $q->where('ruang_id', (int) $filters['ruang']))
            ->orderBy('hari')->orderBy('jam_mulai')->get();
    }

    /** "7:30" / "07:30" → "07:30:00" */
    public static function time(string $value): string
    {
        [$h, $m] = array_pad(explode(':', $value), 2, '0');

        return sprintf('%02d:%02d:00', (int) $h, (int) $m);
    }
}

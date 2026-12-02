<?php

declare(strict_types=1);

namespace App\Siakad\Perkuliahan;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Perkuliahan\Models\Kelas;
use Illuminate\Support\Facades\DB;

/** Copies classes (with lecturers and weekly slots) between terms. */
class Salin
{
    /**
     * From the same term type one year earlier into $target. Existing classes
     * (same course + name) are skipped; only classes within the user's scope are copied.
     *
     * @return int|null number of classes created, null when there is no source term
     */
    public function fromPreviousYear(Semester $target): ?int
    {
        $source = Semester::query()->where('tahun', $target->tahun - 1)->where('jenis', $target->jenis)->first();
        if ($source === null) {
            return null;
        }

        return DB::transaction(function () use ($source, $target) {
            $created = 0;
            foreach (Kelas::query()->where('semester_id', $source->id)->with(['dosen', 'jadwal'])->get() as $kelas) {
                $exists = Kelas::withoutDataScope()->where('semester_id', $target->id)->where('mata_kuliah_id', $kelas->mata_kuliah_id)->where('nama', $kelas->nama)->exists();
                if ($exists) {
                    continue;
                }

                $copy = $kelas->replicate(['feeder_id']);
                $copy->semester_id = $target->id;
                $copy->save();
                $copy->dosen()->attach($kelas->dosen->mapWithKeys(fn ($d) => [$d->id => ['rencana_pertemuan' => $d->pivot?->getAttribute('rencana_pertemuan') ?? 16]])->all());
                foreach ($kelas->jadwal as $slot) {
                    $copy->jadwal()->create($slot->only(['hari', 'jam_mulai', 'jam_selesai', 'ruang_id']));
                }
                $created++;
            }

            return $created;
        });
    }
}

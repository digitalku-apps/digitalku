<?php

declare(strict_types=1);

namespace App\Siakad\Perkuliahan\Import;

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Ruang;
use App\Siakad\Perkuliahan\Models\Jadwal;
use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Support\ImportHelpers;
use Closure;
use Digitalku\Modules\ImportExport\Import\ImportColumn;
use Digitalku\Modules\ImportExport\Import\Importer;
use Illuminate\Database\Eloquent\Model;

/**
 * Classes with their lecturers and weekly slots from Excel/CSV, one row per class
 * (term + course + class name). Slots: "Senin 07:30-09:10 R101; Rabu 10:00-11:40".
 * Slots are checked for room/lecturer clashes like the class page does.
 */
class KelasImporter extends Importer
{
    use ImportHelpers;

    public function key(): string
    {
        return 'siakad.kelas';
    }

    public function label(): string
    {
        return __('siakad::siakad.kelas.title');
    }

    public function description(): ?string
    {
        return __('siakad::siakad.import.kelas_description');
    }

    public function permission(): ?string
    {
        return 'siakad.kelas.create';
    }

    /** Matched on term + course + class name, so no single key column. */
    public function supportsUpdate(): bool
    {
        return true;
    }

    public function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.kelas.'.$k);
        $h = fn (string $k, array $r = []) => __('siakad::siakad.import.'.$k, $r);

        return [
            ImportColumn::make('semester')->label(__('siakad::siakad.semester.title'))->required()->rules([$this->semesterRule()])
                ->example($this->exampleSemester())->hint($h('semester_hint')),
            ImportColumn::make('kode_mk')->label(__('siakad::siakad.matakuliah.kode'))->required()->rules(['string', 'max:20'])
                ->example('IF101')->aliases(['kode mk', 'kode matakuliah', 'mata kuliah']),
            ImportColumn::make('prodi')->label(__('siakad::siakad.prodi.title'))->rules([$this->prodiRule()])->example($this->exampleProdi())->hint($h('kelas_prodi_hint')),
            ImportColumn::make('nama')->label($t('nama'))->rules(['string', 'max:10', 'regex:/^[0-9A-Za-z\- ]+$/'])->example('A')->hint($h('kelas_nama_hint'))->aliases(['kelas', 'nama kelas']),
            ImportColumn::make('kuota')->label($t('kuota'))->number()->rules(['integer', 'min:1', 'max:1000'])->example('40'),
            ImportColumn::make('dosen')->label($t('dosen'))->list()->rules([$this->dosenListRule()])->example('0011223344')->hint($h('kelas_dosen_hint'))->aliases(['dosen pengampu', 'nidn']),
            ImportColumn::make('jadwal')->label(__('siakad::siakad.jadwal.title'))->rules(['string', 'max:300'])->example('Senin 07:30-09:10 R101; Rabu 10:00-11:40')->hint($h('jadwal_hint')),
        ];
    }

    /** @return list<string> */
    public function instructions(): array
    {
        return [__('siakad::siakad.import.jadwal_hint'), __('siakad::siakad.import.kelas_note'), $this->prodiList()];
    }

    public function find(array $row): ?Model
    {
        $semester = $this->semesterId($row['semester'] ?? null);
        $mk = $this->mk($row);

        return $semester === null || $mk === null ? null
            : Kelas::query()->where('semester_id', $semester)->where('mata_kuliah_id', $mk->id)->where('nama', self::nama($row))->first();
    }

    public function rules(array $row, ?Model $existing): array
    {
        return ['kode_mk' => [$this->mkRule($row)], 'jadwal' => [function (string $attribute, mixed $value, Closure $fail) use ($row, $existing): void {
            $slots = $this->slots($value, $error);
            if ($error !== null) {
                $fail(__('siakad::siakad.import.'.$error[0], $error[1]));

                return;
            }
            $semester = $this->semesterId($row['semester'] ?? null);
            $mk = $this->mk($row);
            if ($slots === [] || $semester === null || $mk === null) {
                return;
            }
            /** @var Kelas|null $existing */
            $kelas = $existing ?? new Kelas(['semester_id' => $semester, 'mata_kuliah_id' => $mk->id, 'nama' => self::nama($row)]);
            $dosen = array_values(array_unique([...($existing?->dosen()->pluck('sia_dosen.id')->map(fn ($id) => (int) $id)->all() ?? []), ...$this->dosenIds($row)]));
            foreach ($slots as $i => $slot) {
                foreach (array_slice($slots, $i + 1) as $other) {
                    if ($other['hari'] === $slot['hari'] && $other['mulai'] < $slot['selesai'] && $other['selesai'] > $slot['mulai']) {
                        $fail(__('siakad::siakad.import.jadwal_overlap'));

                        return;
                    }
                }
                if ($existing !== null && $this->hasSlot($existing, $slot)) {
                    continue;
                }
                $clashes = Jadwal::clashes($kelas, $slot['hari'], $slot['mulai'], $slot['selesai'], $slot['ruang'], null, $dosen);
                if ($clashes !== []) {
                    $fail($clashes[0]);

                    return;
                }
            }
        }]];
    }

    public function create(array $row): void
    {
        $mk = $this->mk($row);
        $kelas = new Kelas;
        $kelas->fill([
            'semester_id' => $this->semesterId($row['semester']),
            'mata_kuliah_id' => $mk?->id,
            'prodi_id' => $this->prodiId($row['prodi'] ?? null) ?? $mk?->prodi_id,
            'nama' => self::nama($row),
            'kuota' => $row['kuota'] ?? null,
        ])->save();
        $this->attach($kelas, $row);
    }

    public function update(Model $record, array $row): void
    {
        /** @var Kelas $record */
        if (filled($row['kuota'] ?? null)) {
            $record->fill(['kuota' => $row['kuota']])->save();
        }
        $this->attach($record, $row);
    }

    /**
     * Adds the lecturers and slots not there yet (an update never removes any).
     *
     * @param  array<string, mixed>  $row
     */
    private function attach(Kelas $kelas, array $row): void
    {
        $rencana = (int) setting('akademik.perkuliahan.pertemuan', 16);
        $kelas->dosen()->syncWithoutDetaching(array_fill_keys($this->dosenIds($row), ['rencana_pertemuan' => $rencana]));
        foreach ($this->slots($row['jadwal'] ?? null, $error) as $slot) {
            if (! $this->hasSlot($kelas, $slot)) {
                $kelas->jadwal()->create(['hari' => $slot['hari'], 'jam_mulai' => $slot['mulai'], 'jam_selesai' => $slot['selesai'], 'ruang_id' => $slot['ruang']]);
            }
        }
    }

    /** @param array{hari: int, mulai: string, selesai: string, ruang: int|null} $slot */
    private function hasSlot(Kelas $kelas, array $slot): bool
    {
        return $kelas->jadwal()->where('hari', $slot['hari'])->where('jam_mulai', $slot['mulai'])->where('jam_selesai', $slot['selesai'])->exists();
    }

    /** @param array<string, mixed> $row */
    private static function nama(array $row): string
    {
        $nama = is_scalar($row['nama'] ?? null) ? strtoupper(trim((string) $row['nama'])) : '';

        return $nama !== '' ? $nama : 'A';
    }

    /**
     * Course by code: within the given program, else the only course with that code in scope.
     *
     * @param  array<string, mixed>  $row
     */
    private function mk(array $row): ?MataKuliah
    {
        $kode = is_scalar($row['kode_mk'] ?? null) ? trim((string) $row['kode_mk']) : '';
        if ($kode === '') {
            return null;
        }
        $prodi = $this->prodiId($row['prodi'] ?? null);
        $found = MataKuliah::query()->where('kode', $kode)->when($prodi !== null, fn ($q) => $q->where('prodi_id', $prodi))->limit(2)->get();

        return $found->count() === 1 ? $found->first() : null;
    }

    /**
     * The course code must name exactly one course (within the program when given).
     *
     * @param  array<string, mixed>  $row
     * @return Closure(string, mixed, Closure): void
     */
    private function mkRule(array $row): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($row): void {
            if (! is_scalar($value) || trim((string) $value) === '' || $this->mk($row) !== null) {
                return;
            }
            $count = MataKuliah::query()->where('kode', trim((string) $value))->count();
            $fail($count > 1 && $this->prodiId($row['prodi'] ?? null) === null
                ? __('siakad::siakad.import.ambiguous_mk', ['value' => (string) $value])
                : __('siakad::siakad.import.unknown_mk', ['value' => (string) $value]));
        };
    }

    /** @return Closure(string, mixed, Closure): void */
    private function dosenListRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            foreach ((array) $value as $id) {
                if (filled($id) && $this->dosenId($id) === null) {
                    $fail(__('siakad::siakad.import.unknown_dosen', ['value' => (string) $id]));

                    return;
                }
            }
        };
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<int>
     */
    private function dosenIds(array $row): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($id) => $this->dosenId($id), (array) ($row['dosen'] ?? [])))));
    }

    /**
     * "Senin 07:30-09:10 R101; Rabu 10:00-11:40" → slots. Days: Indonesian/English names or 1–7 (Monday = 1).
     *
     * @param  array{0: string, 1: array<string, string>}|null  $error  set to [lang key, replacements] when the text is invalid
     * @return list<array{hari: int, mulai: string, selesai: string, ruang: int|null}>
     */
    private function slots(mixed $value, ?array &$error = null): array
    {
        $error = null;
        $slots = [];
        $text = is_scalar($value) ? trim((string) $value) : '';
        foreach (preg_split('/[;\n]+/', $text) ?: [] as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            if (! preg_match('/^(\S+)\s+(\d{1,2})[:.](\d{2})\s*[-–]\s*(\d{1,2})[:.](\d{2})(?:\s+(.+))?$/u', $part, $m)) {
                $error = ['jadwal_format', ['value' => $part]];

                return [];
            }
            $hari = self::hari($m[1]);
            $mulai = sprintf('%02d:%02d:00', (int) $m[2], (int) $m[3]);
            $selesai = sprintf('%02d:%02d:00', (int) $m[4], (int) $m[5]);
            if ($hari === null || (int) $m[2] > 23 || (int) $m[4] > 23 || (int) $m[3] > 59 || (int) $m[5] > 59 || $selesai <= $mulai) {
                $error = ['jadwal_format', ['value' => $part]];

                return [];
            }
            $ruang = null;
            if (isset($m[6]) && trim($m[6]) !== '') {
                $ruang = Ruang::query()->where('kode', trim($m[6]))->where('aktif', true)->value('id');
                if ($ruang === null) {
                    $error = ['unknown_ruang', ['value' => trim($m[6])]];

                    return [];
                }
            }
            $slots[] = ['hari' => $hari, 'mulai' => $mulai, 'selesai' => $selesai, 'ruang' => $ruang === null ? null : (int) $ruang];
        }

        return $slots;
    }

    private static function hari(string $value): ?int
    {
        $value = mb_strtolower(trim($value));
        if (ctype_digit($value)) {
            return in_array((int) $value, Jadwal::HARI, true) ? (int) $value : null;
        }
        $names = [
            1 => ['senin', 'monday', 'mon', 'الاثنين'], 2 => ['selasa', 'tuesday', 'tue', 'الثلاثاء'], 3 => ['rabu', 'wednesday', 'wed', 'الأربعاء'],
            4 => ['kamis', 'thursday', 'thu', 'الخميس'], 5 => ['jumat', "jum'at", 'friday', 'fri', 'الجمعة'], 6 => ['sabtu', 'saturday', 'sat', 'السبت'],
            7 => ['minggu', 'ahad', 'sunday', 'sun', 'الأحد'],
        ];
        foreach ($names as $hari => $list) {
            if (in_array($value, $list, true)) {
                return $hari;
            }
        }

        return null;
    }
}

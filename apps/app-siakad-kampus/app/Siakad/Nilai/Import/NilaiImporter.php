<?php

declare(strict_types=1);

namespace App\Siakad\Nilai\Import;

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Akademik\Skala;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Krs\Models\KrsDetail;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Support\ImportHelpers;
use Closure;
use Digitalku\Core\Audit\Audit;
use Digitalku\Modules\ImportExport\Import\ImportColumn;
use Digitalku\Modules\ImportExport\Import\Importer;
use Illuminate\Database\Eloquent\Model;

/**
 * Final grades of past terms from an old system (one row = student + term + course).
 * Creates what the grade history needs: an approved KRS for the term, the class
 * (name from the file, default "A") with its grades locked, and the KRS line with
 * letter and weight from the program's grade scale — so KHS, transcript and IPK
 * count it. Only terms before the active one: current grades go through the class page.
 */
class NilaiImporter extends Importer
{
    use ImportHelpers;

    public function key(): string
    {
        return 'siakad.nilai';
    }

    public function label(): string
    {
        return __('siakad::siakad.import.nilai_label');
    }

    public function description(): ?string
    {
        return __('siakad::siakad.import.nilai_description');
    }

    public function permission(): ?string
    {
        return 'siakad.nilai.update';
    }

    /** Matched on student + term + course, so no single key column. */
    public function supportsUpdate(): bool
    {
        return true;
    }

    public function columns(): array
    {
        $h = fn (string $k, array $r = []) => __('siakad::siakad.import.'.$k, $r);

        return [
            ImportColumn::make('nim')->label('NIM')->required()->rules(['string', 'max:30', $this->mahasiswaRule()])->example('2101001'),
            ImportColumn::make('semester')->label(__('siakad::siakad.semester.title'))->required()->rules([$this->semesterRule(), $this->pastRule()])
                ->example('20221')->hint($h('semester_hint')),
            ImportColumn::make('kode_mk')->label(__('siakad::siakad.matakuliah.kode'))->required()->rules(['string', 'max:20'])
                ->example('IF101')->aliases(['kode mk', 'kode matakuliah', 'mata kuliah']),
            ImportColumn::make('nilai_huruf')->label(__('siakad::siakad.import.col_huruf'))->rules(['string', 'max:3', 'required_without:nilai_angka'])
                ->example('A')->hint($h('nilai_huruf_hint'))->aliases(['huruf', 'nilai', 'grade']),
            ImportColumn::make('nilai_angka')->label(__('siakad::siakad.import.col_angka'))->number()->rules(['numeric', 'min:0', 'max:100'])->example('86')->aliases(['angka', 'skor']),
            ImportColumn::make('kelas')->label(__('siakad::siakad.kelas.nama'))->rules(['string', 'max:10', 'regex:/^[0-9A-Za-z\- ]+$/'])->example('A')->hint($h('kelas_nama_hint')),
        ];
    }

    /** @return list<string> */
    public function instructions(): array
    {
        return [__('siakad::siakad.import.nilai_note'), __('siakad::siakad.import.nilai_scale', ['scale' => implode(', ', Skala::untuk(null)->huruf())])];
    }

    public function find(array $row): ?Model
    {
        $mahasiswa = $this->mahasiswa($row);
        $semester = $this->semesterId($row['semester'] ?? null);
        $mk = $mahasiswa === null ? null : $this->mk($row, $mahasiswa);
        if ($mahasiswa === null || $semester === null || $mk === null) {
            return null;
        }

        return KrsDetail::query()->where('mata_kuliah_id', $mk->id)
            ->whereIn('krs_id', Krs::withoutDataScope()->select('id')->where('mahasiswa_id', $mahasiswa->id)->where('semester_id', $semester))->first();
    }

    public function rules(array $row, ?Model $existing): array
    {
        $mahasiswa = $this->mahasiswa($row);
        if ($mahasiswa === null) {
            return [];
        }

        return [
            // On "nim" (always filled): the class column may be empty (= "A").
            'nim' => [function (string $attribute, mixed $value, Closure $fail) use ($row, $mahasiswa): void {
                $semester = $this->semesterId($row['semester'] ?? null);
                $mk = $this->mk($row, $mahasiswa);
                $kelas = $semester === null || $mk === null ? null : Kelas::query()->withoutGlobalScopes()
                    ->where(['semester_id' => $semester, 'mata_kuliah_id' => $mk->id, 'nama' => self::namaKelas($row)])->first();
                $others = $kelas !== null && $kelas->nilai_dikunci_at === null && KrsDetail::query()->where('kelas_id', $kelas->id)
                    ->whereNotIn('krs_id', Krs::withoutDataScope()->select('id')->where('mahasiswa_id', $mahasiswa->id))->exists();
                if ($others) {
                    $fail(__('siakad::siakad.import.kelas_open', ['kelas' => $kelas->label()]));
                }
            }],
            'kode_mk' => [function (string $attribute, mixed $value, Closure $fail) use ($row, $mahasiswa): void {
                if (is_scalar($value) && trim((string) $value) !== '' && $this->mk($row, $mahasiswa) === null) {
                    $fail(__('siakad::siakad.import.unknown_mk', ['value' => (string) $value]));
                }
            }],
            'nilai_huruf' => [function (string $attribute, mixed $value, Closure $fail) use ($mahasiswa): void {
                $huruf = Skala::untuk($mahasiswa->prodi_id)->huruf();
                if (is_scalar($value) && trim((string) $value) !== '' && ! in_array(strtoupper(trim((string) $value)), $huruf, true)) {
                    $fail(__('siakad::siakad.import.unknown_huruf', ['value' => (string) $value, 'scale' => implode(', ', $huruf)]));
                }
            }],
            'semester' => [function (string $attribute, mixed $value, Closure $fail) use ($mahasiswa): void {
                $semester = $this->semesterId($value);
                $krs = $semester === null ? null : Krs::withoutDataScope()->where('mahasiswa_id', $mahasiswa->id)->where('semester_id', $semester)->first();
                if ($krs !== null && $krs->status !== Krs::DISETUJUI) {
                    $fail(__('siakad::siakad.import.krs_not_approved'));
                }
            }],
        ];
    }

    public function create(array $row): void
    {
        $this->save($row);
    }

    public function update(Model $record, array $row): void
    {
        $this->save($row);
    }

    /** @param array<string, mixed> $row */
    private function save(array $row): void
    {
        $mahasiswa = $this->mahasiswa($row) ?? throw new \RuntimeException('student');
        $semester = (int) $this->semesterId($row['semester']);
        $mk = $this->mk($row, $mahasiswa) ?? throw new \RuntimeException('course');
        $nama = self::namaKelas($row);

        $kelas = Kelas::query()->withoutGlobalScopes()->firstOrCreate(
            ['semester_id' => $semester, 'mata_kuliah_id' => $mk->id, 'nama' => $nama],
            ['prodi_id' => $mk->prodi_id],
        );
        if ($kelas->nilai_dikunci_at === null) {
            $kelas->forceFill(['nilai_dikunci_at' => now(), 'nilai_dikunci_oleh' => auth()->id()])->save();
            Audit::record('siakad.nilai.locked', log: 'siakad', subject: $kelas, properties: ['via' => 'import']);
        }

        $krs = Krs::withoutDataScope()->firstOrNew(['mahasiswa_id' => $mahasiswa->id, 'semester_id' => $semester]);
        if (! $krs->exists) {
            $krs->fill([
                'prodi_id' => $mahasiswa->prodi_id, 'user_id' => $mahasiswa->user_id, 'dosen_wali_id' => $mahasiswa->dosen_wali_id,
                'batas_sks' => 24, 'status' => Krs::DISETUJUI, 'disetujui_at' => now(), 'disetujui_oleh' => auth()->id(),
                'catatan' => __('siakad::siakad.import.nilai_krs_note'),
            ])->save();
        }

        $skala = Skala::untuk($mahasiswa->prodi_id);
        $angka = filled($row['nilai_angka'] ?? null) ? round((float) $row['nilai_angka'], 2) : null;
        $huruf = filled($row['nilai_huruf'] ?? null) ? strtoupper(trim((string) $row['nilai_huruf'])) : $skala->nilai((float) $angka)['huruf'];

        KrsDetail::query()->updateOrCreate(
            ['krs_id' => $krs->id, 'mata_kuliah_id' => $mk->id],
            ['kelas_id' => $kelas->id, 'sks' => $mk->sks, 'nilai_angka' => $angka, 'nilai_huruf' => $huruf, 'bobot' => $skala->bobot($huruf)],
        );
    }

    /** @param array<string, mixed> $row */
    private static function namaKelas(array $row): string
    {
        return is_scalar($row['kelas'] ?? null) && trim((string) $row['kelas']) !== '' ? strtoupper(trim((string) $row['kelas'])) : 'A';
    }

    /** @param array<string, mixed> $row */
    private function mahasiswa(array $row): ?Mahasiswa
    {
        $nim = is_scalar($row['nim'] ?? null) ? trim((string) $row['nim']) : '';

        return $nim === '' ? null : Mahasiswa::query()->where('nim', $nim)->first();
    }

    /**
     * Course by code: in the student's program first, else the only course with that code in scope.
     *
     * @param  array<string, mixed>  $row
     */
    private function mk(array $row, Mahasiswa $mahasiswa): ?MataKuliah
    {
        $kode = is_scalar($row['kode_mk'] ?? null) ? trim((string) $row['kode_mk']) : '';
        if ($kode === '') {
            return null;
        }
        $own = MataKuliah::withoutDataScope()->where('prodi_id', $mahasiswa->prodi_id)->where('kode', $kode)->first();
        if ($own !== null) {
            return $own;
        }
        $found = MataKuliah::query()->where('kode', $kode)->limit(2)->get();

        return $found->count() === 1 ? $found->first() : null;
    }

    /** @return Closure(string, mixed, Closure): void */
    private function mahasiswaRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_scalar($value) && trim((string) $value) !== '' && $this->mahasiswa(['nim' => $value]) === null) {
                $fail(__('siakad::siakad.import.unknown_mahasiswa', ['value' => (string) $value]));
            }
        };
    }

    /** Only terms before the active one. @return Closure(string, mixed, Closure): void */
    private function pastRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $id = $this->semesterId($value);
            $active = Semester::active();
            if ($id !== null && $active !== null && (string) Semester::query()->whereKey($id)->value('kode') >= $active->kode) {
                $fail(__('siakad::siakad.import.semester_not_past', ['active' => $active->name()]));
            }
        };
    }
}

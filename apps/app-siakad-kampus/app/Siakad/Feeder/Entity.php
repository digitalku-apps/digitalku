<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Krs\Models\Krs;
use Digitalku\Modules\Feeder\Contracts\FeederEntity;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\MappingException;
use Illuminate\Support\Facades\DB;

/**
 * Shared helpers for the Siakad → Neo Feeder mappings (spec 20 §14).
 * Term-bound data (classes, lecturers, participants, grades, activity) uses the
 * term chosen for the run ($options['period'] = semester id), else the active term.
 */
abstract class Entity implements FeederEntity
{
    public function label(): string
    {
        return __('siakad::siakad.feeder.entities.'.$this->key());
    }

    /** @param  array<string, mixed>  $options */
    protected function semester(array $options): ?Semester
    {
        $id = $options['period'] ?? null;

        return is_numeric($id) ? (Semester::query()->find((int) $id) ?? Semester::active()) : Semester::active();
    }

    /**
     * Scope for removable term-bound entities: the term code.
     *
     * @param  array<string, mixed>  $options
     */
    public function scope(array $options): string
    {
        return $this->semester($options)->kode ?? '-';
    }

    /**
     * Fields that differ between the local payload and the Feeder row (trimmed
     * strings, numbers as numbers, dates in any Feeder format).
     *
     * @param  array<string, mixed>  $local
     * @param  array<string, mixed>|null  $feeder
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    protected function differences(array $local, ?array $feeder): array
    {
        if ($feeder === null) {
            throw new MappingException(__('siakad::siakad.feeder.err.not_in_feeder'));
        }
        $diff = [];
        foreach ($local as $field => $value) {
            $other = $feeder[$field] ?? null;
            if (self::normal($value) !== self::normal($other)) {
                $diff[$field] = [$value, $other];
            }
        }

        return $diff;
    }

    private static function normal(mixed $value): string
    {
        $value = is_string($value) ? trim($value) : $value;
        if (is_numeric($value)) {
            return (string) round((float) $value, 2);
        }
        if (is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})|^(\d{2})-(\d{2})-(\d{4})$/', $value, $m)) {
            return isset($m[4]) ? $m[6].'-'.$m[5].'-'.$m[4] : $m[1].'-'.$m[2].'-'.$m[3];
        }

        return mb_strtolower((string) ($value ?? ''));
    }

    /** id_perguruan_tinggi of this campus (GetProfilPT), once per run. */
    protected function idPt(FeederContext $context): string
    {
        return (string) $context->memo('id_pt', function () use ($context) {
            $row = $context->get('GetProfilPT')[0] ?? null;

            return is_array($row) ? (string) ($row['id_perguruan_tinggi'] ?? '') : FeederContext::DRY;
        });
    }

    /** @param  array<string, mixed>  $values  field label → value; throws when any is empty */
    protected function required(array $values): void
    {
        $missing = array_keys(array_filter($values, fn ($v) => $v === null || $v === ''));
        if ($missing !== []) {
            throw new MappingException(__('siakad::siakad.feeder.err.missing', ['fields' => implode(', ', $missing)]));
        }
    }

    /**
     * First "data" value of an insert answer, e.g. id_mahasiswa.
     *
     * @param  array<mixed>  $data
     */
    protected function idFrom(array $data, string $field, FeederContext $context): string
    {
        $id = $data[$field] ?? (is_array($data[0] ?? null) ? ($data[0][$field] ?? null) : null);

        return is_string($id) && $id !== '' ? $id : ($context->dryRun ? FeederContext::DRY : throw new MappingException(__('siakad::siakad.feeder.err.no_id', ['field' => $field])));
    }

    protected static function quote(string $value): string
    {
        return str_replace("'", "''", $value);
    }

    /**
     * Approved KRS rows of the chosen term (graded = published grades only).
     *
     * @param  array<string, mixed>  $options
     * @return iterable<object>
     */
    protected function krsRows(array $options, bool $graded = false): iterable
    {
        $semester = $this->semester($options);
        if ($semester === null) {
            return [];
        }

        return DB::table('sia_krs_detail as d')->join('sia_krs as k', 'k.id', '=', 'd.krs_id')->join('sia_kelas as c', 'c.id', '=', 'd.kelas_id')
            ->join('sia_mahasiswa as m', 'm.id', '=', 'k.mahasiswa_id')->join('sia_mata_kuliah as mk', 'mk.id', '=', 'd.mata_kuliah_id')
            ->where('k.semester_id', $semester->id)->where('k.status', Krs::DISETUJUI)
            ->when($graded, fn ($q) => $q->whereNotNull('c.nilai_dikunci_at')->whereNotNull('d.nilai_huruf'))
            ->orderBy('d.id')
            ->get(['d.id', 'd.kelas_id', 'k.mahasiswa_id', 'm.nim', 'mk.kode', 'c.nama as kelas', 'd.nilai_angka', 'd.nilai_huruf', 'd.bobot']);
    }
}

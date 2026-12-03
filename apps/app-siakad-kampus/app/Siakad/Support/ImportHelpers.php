<?php

declare(strict_types=1);

namespace App\Siakad\Support;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Orang\Models\Dosen;
use Closure;
use Digitalku\Modules\ImportExport\Import\Importer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Lookups and rules shared by the SIAKAD importers (spec 20 §3): programs by
 * code or name within the importing user's scope, lecturers by any national
 * id, terms by code or name, case-insensitive choices.
 *
 * @phpstan-require-extends Importer
 */
trait ImportHelpers
{
    /** @var array<string, int>|null lower-case code / label → program id, within scope */
    private ?array $prodiLookup = null;

    /** @var array<string, int>|null lower-case code / name → term id */
    private ?array $semesterLookup = null;

    protected function prodiId(mixed $value): ?int
    {
        if (! is_scalar($value) || trim((string) $value) === '') {
            return null;
        }
        if ($this->prodiLookup === null) {
            $this->prodiLookup = [];
            foreach (Prodi::query()->get() as $prodi) {
                $this->prodiLookup[mb_strtolower($prodi->kode)] = $prodi->id;
                $this->prodiLookup[mb_strtolower($prodi->label())] = $prodi->id;
            }
        }

        return $this->prodiLookup[mb_strtolower(trim((string) $value))] ?? null;
    }

    /** Code of the first program in scope, as the template example. */
    protected function exampleProdi(): string
    {
        return (string) (Prodi::query()->orderBy('kode')->value('kode') ?? '55201');
    }

    /** Template instruction line listing the program codes the importing user may use. */
    protected function prodiList(): string
    {
        $codes = Prodi::query()->orderBy('kode')->get()->map(fn (Prodi $p) => $p->kode.' = '.$p->label())->implode('; ');

        return __('siakad::siakad.import.prodi_list', ['list' => $codes !== '' ? $codes : '—']);
    }

    /** Lecturer by NIDN, NIDK, NUPTK or NIP. */
    protected function dosenId(mixed $value): ?int
    {
        if (! is_scalar($value) || trim((string) $value) === '') {
            return null;
        }
        $value = trim((string) $value);
        $id = Dosen::withoutDataScope()->where(fn ($q) => $q->where('nidn', $value)->orWhere('nidk', $value)->orWhere('nuptk', $value)->orWhere('nip', $value))->value('id');

        return $id === null ? null : (int) $id;
    }

    /** @return Closure(string, mixed, Closure): void */
    protected function prodiRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value !== null && $value !== '' && $this->prodiId($value) === null) {
                $fail(__('siakad::siakad.import.unknown_prodi', ['value' => (string) $value]));
            }
        };
    }

    /**
     * Case-insensitive choice from a fixed list.
     *
     * @param  list<string>  $values
     * @return Closure(string, mixed, Closure): void
     */
    protected function choiceRule(array $values): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($values): void {
            if ($value !== null && $value !== '' && $this->choice($value, $values) === null) {
                $fail(__('siakad::siakad.import.invalid_choice', ['values' => implode(', ', $values)]));
            }
        };
    }

    /** @param  list<string>  $values */
    protected function choice(mixed $value, array $values): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }
        $normalize = fn (string $text) => Str::of($text)->trim()->lower()->replace([' ', '-'], '_')->toString();
        $wanted = $normalize((string) $value);
        foreach ($values as $option) {
            if ($normalize($option) === $wanted) {
                return $option;
            }
        }

        return null;
    }

    public function authorizeRow(array $row, ?Model $existing): ?string
    {
        $user = auth()->user();
        $resource = Str::after($this->key(), 'siakad.');
        if ($existing !== null && ! ($user !== null && $user->can("siakad.{$resource}.update"))) {
            return __('siakad::siakad.import.cannot_update');
        }

        return null;
    }

    /**
     * Only the filled values, so updating from a partial file keeps what is there.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected static function filled(array $values): array
    {
        return array_filter($values, fn ($v) => $v !== null && $v !== '');
    }

    /** Term by code ("20251") or name ("2025/2026 Ganjil"). */
    protected function semesterId(mixed $value): ?int
    {
        if (! is_scalar($value) || trim((string) $value) === '') {
            return null;
        }
        if ($this->semesterLookup === null) {
            $this->semesterLookup = [];
            foreach (Semester::query()->get() as $semester) {
                $this->semesterLookup[mb_strtolower($semester->kode)] = $semester->id;
                foreach (['id', 'en', 'ar'] as $locale) {
                    $this->semesterLookup[mb_strtolower($semester->name($locale))] = $semester->id;
                }
            }
        }

        return $this->semesterLookup[mb_strtolower(trim((string) $value))] ?? null;
    }

    /** @return Closure(string, mixed, Closure): void */
    protected function semesterRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value !== null && $value !== '' && $this->semesterId($value) === null) {
                $fail(__('siakad::siakad.import.unknown_semester', ['value' => (string) $value]));
            }
        };
    }

    /** Code of the latest term, as the template example. */
    protected function exampleSemester(): string
    {
        return (string) (Semester::query()->orderByDesc('kode')->value('kode') ?? '20251');
    }
}

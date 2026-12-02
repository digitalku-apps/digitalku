<?php

declare(strict_types=1);

namespace App\Siakad\Install;

use App\Siakad\Akademik\Models\Semester;
use Digitalku\Modules\Installer\Steps\Context;
use Digitalku\Modules\Installer\Steps\Step;
use Digitalku\Modules\Installer\Steps\StepField;

/**
 * Installer step (spec 20 §13): campus identity for PDDikti (code, name,
 * abbreviation) and the first academic term, created and made active.
 */
class TahunAkademikStep extends Step
{
    public function key(): string
    {
        return 'siakad_akademik';
    }

    public function label(): string
    {
        return __('siakad::siakad.install.label');
    }

    public function description(): ?string
    {
        return __('siakad::siakad.install.description');
    }

    public function fields(Context $context): array
    {
        $t = fn (string $k) => __('siakad::siakad.install.'.$k);
        [$tahun, $jenis] = self::defaultTerm();

        return [
            StepField::make('kode_pt', 'text', $t('kode_pt'))->help(__('siakad::siakad.settings.identity.kode_pt_help')),
            StepField::make('nama_pt', 'text', $t('nama_pt'))->default(setting('general.identity.name')),
            StepField::make('singkatan', 'text', $t('singkatan')),
            StepField::make('tahun', 'number', $t('tahun'))->help($t('tahun_help'))->default($tahun),
            StepField::make('jenis', 'select', $t('jenis'))->default($jenis === 2 ? 'genap' : 'ganjil')
                ->options(['ganjil' => __('siakad::siakad.semester.jenis.1'), 'genap' => __('siakad::siakad.semester.jenis.2')]),
        ];
    }

    public function rules(Context $context): array
    {
        return [
            'kode_pt' => ['nullable', 'string', 'max:10'],
            'nama_pt' => ['required', 'string', 'max:150'],
            'singkatan' => ['nullable', 'string', 'max:30'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'jenis' => ['required', 'in:ganjil,genap'],
        ];
    }

    public function handle(array $input, Context $context): void
    {
        settings()->setMany([
            'kampus.identity.kode_pt' => $input['kode_pt'] ?? null,
            'kampus.identity.nama' => $input['nama_pt'],
            'kampus.identity.singkatan' => $input['singkatan'] ?? null,
        ]);
        $semester = Semester::query()->firstOrCreate(['tahun' => (int) $input['tahun'], 'jenis' => $input['jenis'] === 'genap' ? 2 : 1]);
        $semester->activate();
        $context->say(__('siakad::siakad.install.created', ['semester' => $semester->name()]));
    }

    /** @return array{0: int, 1: int} academic year and term for today (odd term from August) */
    public static function defaultTerm(): array
    {
        $month = (int) now()->format('n');
        $year = (int) now()->format('Y');

        return $month >= 8 ? [$year, 1] : ($month === 1 ? [$year - 1, 1] : [$year - 1, 2]);
    }
}

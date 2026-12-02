<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Livewire;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Keuangan\KeuanganException;
use App\Siakad\Keuangan\Models\Tarif;
use App\Siakad\Keuangan\Penagihan;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Manual bill for one student; items one per line "name=amount". */
class TagihanManual extends DrawerForm
{
    /**
     * Students the user may bill (finance staff, program scope).
     *
     * @return array<int, string>
     */
    public static function mahasiswaOptions(): array
    {
        return Mahasiswa::query()->whereNotIn('status', ['lulus', 'mengundurkan_diri', 'dikeluarkan', 'wafat'])->orderBy('nim')
            ->get(['id', 'nim', 'nama'])->mapWithKeys(fn (Mahasiswa $m) => [$m->id => $m->nim.' — '.$m->nama])->all();
    }

    protected function drawerName(): string
    {
        return 'siakad-tagihan-manual';
    }

    protected function title(): ?string
    {
        return __('siakad::siakad.keuangan.manual');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);
        $mahasiswa = self::mahasiswaOptions();
        $semester = Semester::options();

        return [
            Field::select('mahasiswa_id')->label(__('siakad::siakad.mahasiswa.title'))->required()->searchable()->options($mahasiswa)->rules([Rule::in(array_keys($mahasiswa))]),
            Grid::make(2, [
                Field::select('jenis')->label($t('jenis'))->required()->default('lain')
                    ->options(collect(Tarif::JENIS)->mapWithKeys(fn ($j) => [$j => $t('jenis_'.$j)])->all())->rules([Rule::in(Tarif::JENIS)]),
                Field::select('semester_id')->label(__('siakad::siakad.semester.title'))->options($semester)->default(Semester::active()?->id)->rules(['nullable', Rule::in(array_keys($semester))]),
            ]),
            Field::textarea('items')->label($t('items'))->required()->rows(3)->rules(['max:2000'])->help($t('items_help')),
            Field::toggle('pakai_potongan')->label($t('apply_discount'))->default(false),
            Grid::make(2, [
                Field::date('jatuh_tempo')->label($t('due'))->default(now()->addDays((int) setting('akademik.keuangan.jatuh_tempo_hari', 30))->toDateString())->rules(['nullable', 'date']),
                Field::text('keterangan')->label($t('note'))->rules(['nullable', 'max:191']),
            ]),
        ];
    }

    protected function load(string|int $id): array
    {
        return [];
    }

    protected function save(array $data): mixed
    {
        abort_unless(auth()->user()?->can('siakad.tagihan.create') ?? false, 403);
        $items = [];
        foreach (preg_split('/\R/', (string) $data['items']) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parts = explode('=', $line);
            $nominal = trim((string) array_pop($parts));
            $items[] = ['nama' => trim(implode('=', $parts)), 'nominal' => str_replace(['.', ','], ['', '.'], $nominal)];
        }
        $m = Mahasiswa::withoutDataScope()->findOrFail((int) $data['mahasiswa_id']);
        $semester = filled($data['semester_id'] ?? null) ? Semester::query()->find((int) $data['semester_id']) : null;
        try {
            $tagihan = app(Penagihan::class)->buatManual($m, $semester, (string) $data['jenis'], $items, (bool) ($data['pakai_potongan'] ?? false),
                filled($data['jatuh_tempo'] ?? null) ? Carbon::parse((string) $data['jatuh_tempo']) : null, $data['keterangan'] ?? null, auth()->user());
        } catch (KeuanganException $e) {
            throw ValidationException::withMessages(['data.items' => $e->getMessage()]);
        }
        $this->redirectRoute('dk.siakad.admin.keuangan.tagihan.show', $tagihan->id);

        return $tagihan;
    }

    protected function savedMessage(): string
    {
        return __('siakad::siakad.keuangan.created');
    }
}

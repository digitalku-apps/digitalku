<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Livewire;

use App\Siakad\Keuangan\Akses;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Audit\Audit;
use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Validation\Rule;

/** UKT group and discount / scholarship of a student (finance staff in scope). */
class MahasiswaKeuanganForm extends DrawerForm
{
    protected function drawerName(): string
    {
        return 'siakad-mahasiswa-keuangan';
    }

    protected function title(): ?string
    {
        return __('siakad::siakad.keuangan.student_finance');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);

        return [
            Field::text('kelompok_ukt')->label($t('kelompok_ukt'))->rules(['nullable', 'max:10'])->help($t('kelompok_ukt_help')),
            Grid::make(2, [
                Field::select('potongan_jenis')->label($t('discount_type'))->options(['nominal' => $t('discount_nominal'), 'persen' => $t('discount_percent')])
                    ->rules(['nullable', Rule::in(['nominal', 'persen'])]),
                Field::number('potongan_nilai')->label($t('discount_value'))->rules(['nullable', 'numeric', 'min:0', 'max:999999999999']),
            ]),
            Field::text('potongan_keterangan')->label($t('discount_note'))->rules(['nullable', 'max:191'])->help($t('discount_note_help')),
        ];
    }

    protected function load(string|int $id): array
    {
        $m = $this->target($id);

        return $m->only(['kelompok_ukt', 'potongan_jenis', 'potongan_nilai', 'potongan_keterangan']);
    }

    protected function save(array $data): mixed
    {
        $m = $this->target($this->recordId ?? 0);
        $before = $m->only(['kelompok_ukt', 'potongan_jenis', 'potongan_nilai', 'potongan_keterangan']);
        $jenis = filled($data['potongan_jenis'] ?? null) ? (string) $data['potongan_jenis'] : null;
        $nilai = $jenis !== null && filled($data['potongan_nilai'] ?? null) ? $data['potongan_nilai'] : null;
        if ($jenis === 'persen' && $nilai !== null && (float) $nilai > 100) {
            $nilai = 100;
        }
        $m->forceFill([
            'kelompok_ukt' => filled($data['kelompok_ukt'] ?? null) ? trim((string) $data['kelompok_ukt']) : null,
            'potongan_jenis' => $nilai === null ? null : $jenis, 'potongan_nilai' => $nilai,
            'potongan_keterangan' => $nilai === null ? null : ($data['potongan_keterangan'] ?? null),
        ])->saveQuietly();
        Audit::record('siakad.mahasiswa.finance', log: 'siakad', subject: $m, properties: ['before' => $before, 'after' => $m->only(array_keys($before))]);

        return $m;
    }

    private function target(string|int $id): Mahasiswa
    {
        $m = Mahasiswa::withoutDataScope()->findOrFail($id);
        abort_unless(app(Akses::class)->canBill(auth()->user(), $m) && (auth()->user()?->can('siakad.tagihan.update') ?? false), 403);

        return $m;
    }
}

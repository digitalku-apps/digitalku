<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Livewire;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Keuangan\Akses;
use App\Siakad\Keuangan\Models\Dispensasi;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Dispensation: student + term, reason, valid until a date (audited via Auditable). */
class DispensasiForm extends MasterForm
{
    protected function model(): string
    {
        return Dispensasi::class;
    }

    protected function permission(): string
    {
        return 'siakad.dispensasi';
    }

    protected function drawerName(): string
    {
        return 'siakad-dispensasi-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.keuangan.dispensasi_create' : 'siakad::siakad.keuangan.dispensasi_edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);
        $mahasiswa = TagihanManual::mahasiswaOptions();
        $semester = Semester::options();

        return [
            Field::select('mahasiswa_id')->label(__('siakad::siakad.mahasiswa.title'))->required()->searchable()->options($mahasiswa)->rules([Rule::in(array_keys($mahasiswa))]),
            Field::select('semester_id')->label(__('siakad::siakad.semester.title'))->required()->options($semester)
                ->default(Semester::active()?->id)->rules([Rule::in(array_keys($semester))]),
            Field::textarea('alasan')->label($t('reason'))->required()->rows(2)->rules(['max:500']),
            Field::date('berlaku_sampai')->label($t('valid_until'))->required()->default(now()->addDays(30)->toDateString())->rules(['date'])->help($t('valid_until_help')),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        $m = Mahasiswa::withoutDataScope()->findOrFail((int) $data['mahasiswa_id']);
        abort_unless(app(Akses::class)->canManageDispensasi(auth()->user(), $m), 403);
        $duplicate = Dispensasi::withoutDataScope()->where('mahasiswa_id', $m->id)->where('semester_id', (int) $data['semester_id'])
            ->when($record->exists, fn ($q) => $q->whereKeyNot($record->getKey()))->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['data.semester_id' => __('siakad::siakad.keuangan.err.dispensasi_exists')]);
        }
        $record->fill(['mahasiswa_id' => $m->id, 'semester_id' => (int) $data['semester_id'], 'alasan' => $data['alasan'], 'berlaku_sampai' => $data['berlaku_sampai']]);
        $record->forceFill(['prodi_id' => $m->prodi_id, 'user_id' => $m->user_id]);
        if (! $record->exists) {
            $record->forceFill(['dibuat_oleh' => auth()->id()]);
        }
    }
}

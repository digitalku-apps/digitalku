<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Livewire;

use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Illuminate\Validation\Rule;

/** Change a student's status (with history); the account follows. */
class MahasiswaStatusForm extends DrawerForm
{
    protected function drawerName(): string
    {
        return 'siakad-mahasiswa-status';
    }

    protected function title(): ?string
    {
        return __('siakad::siakad.mahasiswa.change_status');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.mahasiswa.'.$k);

        return [
            Field::select('status')->label(__('siakad::siakad.status'))->required()
                ->options(collect(Mahasiswa::STATUS)->mapWithKeys(fn ($s) => [$s => $t('status_list.'.$s)])->all())
                ->rules([Rule::in(Mahasiswa::STATUS)]),
            Field::date('tanggal')->label($t('status_date'))->required()->default(now()->toDateString())->rules(['date']),
            Field::textarea('keterangan')->label($t('status_note'))->rows(2)->rules(['max:255'])->help($t('status_note_help')),
        ];
    }

    protected function load(string|int $id): array
    {
        abort_unless(auth()->user()?->can('siakad.mahasiswa.update') ?? false, 403);
        $mahasiswa = Mahasiswa::query()->findOrFail($id);

        return ['status' => $mahasiswa->status, 'tanggal' => now()->toDateString()];
    }

    protected function save(array $data): mixed
    {
        abort_unless(auth()->user()?->can('siakad.mahasiswa.update') ?? false, 403);
        $mahasiswa = Mahasiswa::query()->findOrFail($this->recordId ?? 0);
        if ($data['status'] !== $mahasiswa->status) {
            $mahasiswa->changeStatus((string) $data['status'], $data['keterangan'] ?? null, (string) $data['tanggal']);
        }

        return $mahasiswa;
    }
}

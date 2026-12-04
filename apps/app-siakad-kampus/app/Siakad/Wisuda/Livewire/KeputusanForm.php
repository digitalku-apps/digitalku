<?php

declare(strict_types=1);

namespace App\Siakad\Wisuda\Livewire;

use App\Siakad\Wisuda\Models\Peserta;
use App\Siakad\Wisuda\Wisuda;
use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Approve or refuse one graduation application (with a note shown to the student). */
class KeputusanForm extends DrawerForm
{
    protected function drawerName(): string
    {
        return 'siakad-wisuda-keputusan';
    }

    protected function title(): ?string
    {
        return __('siakad::siakad.wisuda.decide');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.wisuda.'.$k);

        return [
            Field::radio('status')->label($t('decision'))->required()
                ->options([Peserta::DISETUJUI => $t('approve'), Peserta::DITOLAK => $t('refuse')])
                ->rules([Rule::in([Peserta::DISETUJUI, Peserta::DITOLAK])]),
            Field::textarea('catatan')->label($t('catatan'))->help($t('catatan_help'))->rows(3)->rules(['nullable', 'max:2000']),
        ];
    }

    protected function load(string|int $id): array
    {
        $p = $this->peserta($id);

        return ['status' => $p->status === Peserta::DIAJUKAN ? Peserta::DISETUJUI : $p->status, 'catatan' => $p->catatan];
    }

    protected function save(array $data): mixed
    {
        $p = $this->peserta($this->recordId ?? 0);
        try {
            app(Wisuda::class)->putuskan($p, (string) $data['status'], $data['catatan'] ?? null);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['data.status' => collect($e->errors())->flatten()->all()]);
        }
        $this->dispatch('siakad-wisuda-changed');

        return $p;
    }

    private function peserta(string|int $id): Peserta
    {
        abort_unless(auth()->user()?->can('siakad.wisuda.update') ?? false, 403);

        return Peserta::query()->findOrFail($id);
    }
}

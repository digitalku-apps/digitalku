<?php

declare(strict_types=1);

namespace App\Siakad\Wisuda\Livewire;

use App\Siakad\Wisuda\Models\Peserta;
use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Illuminate\Validation\Rule;

/** Diploma number (national PIN) of a graduated participant; stored on the student record. */
class IjazahForm extends DrawerForm
{
    protected function drawerName(): string
    {
        return 'siakad-wisuda-ijazah';
    }

    protected function title(): ?string
    {
        return __('siakad::siakad.wisuda.ijazah');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.wisuda.'.$k);
        $mahasiswaId = $this->recordId !== null ? Peserta::withoutDataScope()->whereKey($this->recordId)->value('mahasiswa_id') : null;

        return [
            Field::text('nomor_ijazah')->label(__('siakad::siakad.mahasiswa.nomor_ijazah'))->help($t('nomor_ijazah_help'))->required()
                ->rules(['max:80', Rule::unique('sia_mahasiswa', 'nomor_ijazah')->ignore($mahasiswaId)]),
        ];
    }

    protected function load(string|int $id): array
    {
        return ['nomor_ijazah' => $this->peserta($id)->mahasiswa?->nomor_ijazah];
    }

    protected function save(array $data): mixed
    {
        $p = $this->peserta($this->recordId ?? 0);
        $p->mahasiswa?->forceFill(['nomor_ijazah' => trim((string) $data['nomor_ijazah'])])->save();
        $this->dispatch('siakad-wisuda-changed');

        return $p;
    }

    private function peserta(string|int $id): Peserta
    {
        abort_unless(auth()->user()?->can('siakad.wisuda.update') ?? false, 403);
        $p = Peserta::query()->with('mahasiswa')->findOrFail($id);
        abort_unless($p->sudahYudisium(), 404);

        return $p;
    }
}

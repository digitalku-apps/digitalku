<?php

declare(strict_types=1);

namespace App\Siakad\Tracer\Livewire;

use App\Siakad\Krs\Akses;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Tracer\Models\Tracer;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Graduate: fill in (and later update) the tracer study. */
class TracerIsi extends Component
{
    /** @var array<string, string|null> */
    public array $isian = [];

    public bool $tersimpan = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.tracer.isi') ?? false, 403);
        $m = $this->mahasiswa();
        $t = $m?->tracer;
        $this->isian = [
            'status' => $t->status ?? '', 'waktu_tunggu' => $t?->waktu_tunggu !== null ? (string) $t->waktu_tunggu : '',
            'instansi' => $t->instansi ?? '', 'jenis_instansi' => $t->jenis_instansi ?? '', 'tingkat' => $t->tingkat ?? '',
            'jabatan' => $t->jabatan ?? '', 'kota' => $t->kota ?? '', 'kesesuaian' => $t?->kesesuaian !== null ? (string) $t->kesesuaian : '',
            'pendapatan' => $t->pendapatan ?? '', 'email' => $t->email ?? ($m->email ?? ''), 'telepon' => $t->telepon ?? ($m->telepon ?? ''), 'saran' => $t->saran ?? '',
        ];
        $this->tersimpan = $t !== null;
    }

    public function simpan(): void
    {
        $m = $this->mahasiswa();
        abort_if($m === null || $m->status !== 'lulus', 403);
        $berkarya = in_array($this->isian['status'] ?? '', Tracer::BERKARYA, true);
        $data = $this->validate([
            'isian.status' => ['required', Rule::in(Tracer::STATUS)],
            'isian.waktu_tunggu' => [$berkarya ? 'required' : 'nullable', 'integer', 'min:0', 'max:120'],
            'isian.instansi' => [$berkarya || ($this->isian['status'] ?? '') === 'studi_lanjut' ? 'required' : 'nullable', 'string', 'max:150'],
            'isian.jenis_instansi' => [$berkarya ? 'required' : 'nullable', Rule::in(Tracer::JENIS)],
            'isian.tingkat' => ['nullable', Rule::in(Tracer::TINGKAT)],
            'isian.jabatan' => ['nullable', 'string', 'max:100'],
            'isian.kota' => ['nullable', 'string', 'max:100'],
            'isian.kesesuaian' => [$berkarya ? 'required' : 'nullable', 'integer', 'between:1,5'],
            'isian.pendapatan' => ['nullable', Rule::in(Tracer::PENDAPATAN)],
            'isian.email' => ['nullable', 'email', 'max:255'],
            'isian.telepon' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
            'isian.saran' => ['nullable', 'string', 'max:2000'],
        ], [], collect(array_keys($this->isian))->mapWithKeys(fn ($k) => ['isian.'.$k => __('siakad::siakad.tracer.field.'.$k)])->all())['isian'];

        $values = [];
        foreach (is_array($data) ? $data : [] as $key => $value) {
            $values[$key] = $value === '' ? null : $value;
        }
        if (! $berkarya) {
            // Workplace questions only apply to graduates who work or run a business.
            $values = array_merge($values, ['waktu_tunggu' => null, 'jenis_instansi' => null, 'tingkat' => null, 'jabatan' => null, 'kesesuaian' => null, 'pendapatan' => null]);
            if ($values['status'] !== 'studi_lanjut') {
                $values['instansi'] = null;
            }
        }
        Tracer::withoutDataScope()->updateOrCreate(['mahasiswa_id' => $m->id], [...$values, 'prodi_id' => $m->prodi_id, 'user_id' => $m->user_id]);
        $this->tersimpan = true;
        $this->dispatch('dk-toast', message: __('siakad::siakad.tracer.saved'), type: 'success');
    }

    private function mahasiswa(): ?Mahasiswa
    {
        return app(Akses::class)->mahasiswaOf(auth()->user())?->load('tracer');
    }

    public function render(): View
    {
        return view('siakad::livewire.tracer-isi', ['mahasiswa' => $this->mahasiswa()]);
    }
}

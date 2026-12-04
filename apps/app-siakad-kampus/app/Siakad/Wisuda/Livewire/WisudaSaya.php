<?php

declare(strict_types=1);

namespace App\Siakad\Wisuda\Livewire;

use App\Siakad\Krs\Akses;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Wisuda\Models\Periode;
use App\Siakad\Wisuda\Wisuda;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/** Student: graduation requirements, registration for the open period and the status of the application. */
class WisudaSaya extends Component
{
    public string $judul = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.wisuda.daftar') ?? false, 403);
        $this->judul = (string) ($this->mahasiswa() !== null ? app(Wisuda::class)->pengajuan($this->mahasiswa())?->judul_ta : '');
    }

    public function daftar(): void
    {
        $m = $this->mahasiswa();
        $periode = Periode::terbuka();
        if ($m === null || $periode === null) {
            throw ValidationException::withMessages(['judul' => __('siakad::siakad.wisuda.closed')]);
        }
        $this->validate(['judul' => ['required', 'string', 'min:10', 'max:500']], [], ['judul' => __('siakad::siakad.wisuda.judul_ta')]);
        app(Wisuda::class)->daftar($m, $periode, $this->judul);
        $this->dispatch('dk-toast', message: __('siakad::siakad.wisuda.registered'), type: 'success');
    }

    private function mahasiswa(): ?Mahasiswa
    {
        return app(Akses::class)->mahasiswaOf(auth()->user());
    }

    public function render(): View
    {
        $m = $this->mahasiswa();
        $wisuda = app(Wisuda::class);

        return view('siakad::livewire.wisuda-saya', [
            'mahasiswa' => $m,
            'syarat' => $m !== null ? $wisuda->syarat($m) : [],
            'memenuhi' => $m !== null && $wisuda->memenuhi($m),
            'pengajuan' => $m !== null ? $wisuda->pengajuan($m) : null,
            'periode' => Periode::terbuka(),
        ]);
    }
}

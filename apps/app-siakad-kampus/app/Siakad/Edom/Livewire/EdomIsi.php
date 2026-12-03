<?php

declare(strict_types=1);

namespace App\Siakad\Edom\Livewire;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Edom\Edom;
use App\Siakad\Edom\Models\Pertanyaan;
use App\Siakad\Krs\Akses;
use App\Siakad\Orang\Models\Mahasiswa;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** A student's lecturer questionnaires for the active term. */
class EdomIsi extends Component
{
    /** "kelasId-dosenId" being filled in */
    public string $pilih = '';

    /** @var array<int|string, string> question id → 1..5 */
    public array $jawaban = [];

    public string $saran = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.edom.isi') ?? false, 403);
    }

    public function buka(string $pair): void
    {
        $this->pilih = $pair;
        $this->jawaban = [];
        $this->saran = '';
        $this->resetValidation();
    }

    public function tutup(): void
    {
        $this->pilih = '';
    }

    public function kirim(): void
    {
        $mahasiswa = $this->mahasiswa();
        abort_if($mahasiswa === null, 403);
        [$kelas, $dosen] = array_map('intval', explode('-', $this->pilih.'-0'));
        $this->validate(['saran' => ['nullable', 'string', 'max:2000']]);

        app(Edom::class)->simpan($mahasiswa, $kelas, $dosen, $this->jawaban, $this->saran);

        $this->pilih = '';
        $this->dispatch('dk-toast', message: __('siakad::siakad.edom.thanks'), type: 'success');
    }

    public function render(): View
    {
        $mahasiswa = $this->mahasiswa();
        $semester = Semester::active();
        $tugas = $mahasiswa !== null && $semester !== null ? app(Edom::class)->tugas($mahasiswa, $semester) : collect();

        return view('siakad::livewire.edom-isi', [
            'aktif' => Edom::aktif(),
            'mahasiswa' => $mahasiswa,
            'semester' => $semester,
            'tugas' => $tugas,
            'terpilih' => $tugas->first(fn ($t) => $t->kelas_id.'-'.$t->dosen_id === $this->pilih && ! $t->sudah),
            'pertanyaan' => Pertanyaan::query()->aktif()->get(),
        ]);
    }

    private function mahasiswa(): ?Mahasiswa
    {
        return app(Akses::class)->mahasiswaOf(auth()->user());
    }
}

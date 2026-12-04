<?php

declare(strict_types=1);

namespace App\Siakad\Pmb\Livewire;

use App\Siakad\Pmb\Models\Pendaftar;
use App\Siakad\Pmb\Pmb;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One applicant: data and files; staff verify, accept / refuse, then enrol as a student. */
class PendaftarDetail extends Component
{
    #[Locked]
    public int $pendaftarId;

    public string $prodi = '';

    public string $catatan = '';

    public string $nim = '';

    public ?string $error = null;

    public function mount(int $pendaftarId): void
    {
        $this->pendaftarId = $pendaftarId;
        $this->pendaftar();
        $this->resetForm();
    }

    public function verifikasi(): void
    {
        $this->act(fn (Pendaftar $p) => app(Pmb::class)->verifikasi($p), __('siakad::siakad.pmb.verified'));
    }

    public function terima(): void
    {
        $this->act(fn (Pendaftar $p) => app(Pmb::class)->terima($p, (int) $this->prodi, $this->catatan), __('siakad::siakad.pmb.accepted'));
    }

    public function tolak(): void
    {
        $this->act(fn (Pendaftar $p) => app(Pmb::class)->tolak($p, $this->catatan), __('siakad::siakad.pmb.refused'));
    }

    public function jadikanMahasiswa(): void
    {
        $this->act(function (Pendaftar $p) {
            $hasil = app(Pmb::class)->jadikanMahasiswa($p, $this->nim);
            if ($hasil['password'] !== null) {
                $this->dispatch('siakad-credentials', name: $hasil['mahasiswa']->nama, username: $hasil['mahasiswa']->nim, password: $hasil['password']);
            }
        }, __('siakad::siakad.pmb.enrolled'));
    }

    /** @param  Closure(Pendaftar): mixed  $action */
    private function act(Closure $action, string $done): void
    {
        abort_unless(auth()->user()?->can('siakad.pmb.update') ?? false, 403);
        $this->error = null;
        try {
            $action($this->pendaftar());
        } catch (ValidationException $e) {
            $this->error = (string) collect($e->errors())->flatten()->first();

            return;
        }
        $this->resetForm();
        $this->dispatch('dk-toast', message: $done, type: 'success');
    }

    private function resetForm(): void
    {
        $p = $this->pendaftar();
        $this->prodi = (string) ($p->prodi_diterima_id ?? $p->prodi1_id);
        $this->catatan = '';
        $this->nim = $p->status === Pendaftar::DITERIMA && $p->mahasiswa_id === null ? app(Pmb::class)->saranNim($p) : '';
    }

    /** Scoped query: a kaprodi only opens applicants whose first choice is in their programs. */
    private function pendaftar(): Pendaftar
    {
        return Pendaftar::query()->with(['gelombang', 'prodi1', 'prodi2', 'prodiDiterima', 'mahasiswa'])->findOrFail($this->pendaftarId);
    }

    public function render(): View
    {
        $p = $this->pendaftar();
        $pilihan = [$p->prodi1_id => (string) $p->prodi1?->label()];
        if ($p->prodi2_id !== null) {
            $pilihan[$p->prodi2_id] = (string) $p->prodi2?->label();
        }

        return view('siakad::livewire.pmb-detail', [
            'p' => $p,
            'canUpdate' => auth()->user()?->can('siakad.pmb.update') ?? false,
            'pilihan' => $pilihan,
        ]);
    }
}

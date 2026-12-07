<?php

declare(strict_types=1);

namespace App\Desa\Surat\Livewire;

use App\Desa\Surat\Alur;
use App\Desa\Surat\Models\Surat;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Drawer to work on one letter: check the request, fix fields, process, finish/approve or refuse (spec 50 §10). */
class SuratProses extends Component
{
    #[Locked]
    public ?int $suratId = null;

    /** @var array<string, string> */
    public array $isian = [];

    public string $alasan = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('desa.surat.view') ?? false, 403);
    }

    /** @param  array<string, mixed>  $params */
    public function open(array $params = []): void
    {
        $surat = Surat::query()->with('jenis')->findOrFail((int) ($params['id'] ?? 0));
        $this->suratId = $surat->id;
        $this->isian = array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $surat->isian ?? []);
        $this->alasan = '';
        $this->resetErrorBag();
    }

    public function proses(Alur $alur): void
    {
        $this->jalankan('desa.surat.proses', fn (Surat $s, User $u) => $alur->proses($s, $u), 'diproses');
    }

    public function simpanIsian(Alur $alur): void
    {
        $surat = $this->surat();
        $this->validate($surat->jenis->aturanIsian(), [], $surat->jenis->labelIsian());
        $this->jalankan('desa.surat.proses', fn (Surat $s) => $alur->ubahIsian($s, $this->isian), 'isian_disimpan');
    }

    public function selesaikan(Alur $alur): void
    {
        $surat = $this->surat();
        $this->validate($surat->jenis->aturanIsian(), [], $surat->jenis->labelIsian());
        $this->jalankan('desa.surat.proses', function (Surat $s, User $u) use ($alur) {
            $alur->ubahIsian($s, $this->isian);
            $alur->selesaikan($s->fresh() ?? $s, $u);
        }, 'diselesaikan');
    }

    public function setujui(Alur $alur): void
    {
        $this->jalankan('desa.surat.ttd', fn (Surat $s) => $alur->setujui($s), 'disetujui');
    }

    public function tolak(Alur $alur): void
    {
        $this->validate(['alasan' => ['required', 'string', 'min:5', 'max:1000']], [], ['alasan' => __('desa::desa.surat.alasan_tolak')]);
        $this->jalankan('desa.surat.proses', fn (Surat $s, User $u) => $alur->tolak($s, $u, trim($this->alasan)), 'ditolak');
    }

    public function buatUlang(Alur $alur): void
    {
        $this->jalankan('desa.surat.proses', fn (Surat $s) => $alur->buatUlangPdf($s), 'pdf_dibuat');
    }

    private function jalankan(string $izin, \Closure $aksi, string $pesan): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->can($izin), 403);
        try {
            $aksi($this->surat(), $user);
        } catch (DomainException $e) {
            $this->dispatch('dk-toast', message: $e->getMessage(), type: 'danger');

            return;
        }
        $this->alasan = '';
        $this->dispatch('dk-toast', message: __('desa::desa.surat.pesan_'.$pesan), type: 'success');
        $this->dispatch('dk-form-saved');
    }

    private function surat(): Surat
    {
        return Surat::query()->with('jenis', 'penduduk.wilayah.parent.parent', 'petugas')->findOrFail($this->suratId ?? 0);
    }

    public function render(): View
    {
        return view('desa::admin.surat-proses', ['surat' => $this->suratId !== null ? $this->surat() : null]);
    }
}

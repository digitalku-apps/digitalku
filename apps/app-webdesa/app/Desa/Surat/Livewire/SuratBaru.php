<?php

declare(strict_types=1);

namespace App\Desa\Surat\Livewire;

use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Surat\Alur;
use App\Desa\Surat\Models\JenisSurat;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Drawer for a letter made at the counter: pick a living resident and a type, fill the fields → finished right away. */
class SuratBaru extends Component
{
    public string $cari = '';

    public ?int $pendudukId = null;

    public ?int $jenisId = null;

    /** @var array<string, string> */
    public array $isian = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('desa.surat.create') ?? false, 403);
    }

    public function open(): void
    {
        $this->reset('cari', 'pendudukId', 'jenisId', 'isian');
        $this->resetErrorBag();
    }

    public function pilih(int $id): void
    {
        $this->pendudukId = Penduduk::query()->hidup()->whereKey($id)->value('id');
        $this->cari = '';
    }

    public function updatedJenisId(): void
    {
        $this->isian = [];
    }

    public function simpan(Alur $alur): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->can('desa.surat.create'), 403);
        $this->validate(['pendudukId' => ['required', 'integer'], 'jenisId' => ['required', 'integer']], [], [
            'pendudukId' => __('desa::desa.surat.pemohon'), 'jenisId' => __('desa::desa.surat.jenis'),
        ]);
        $jenis = JenisSurat::query()->aktif()->findOrFail($this->jenisId);
        $this->validate($jenis->aturanIsian(), [], $jenis->labelIsian());
        $penduduk = Penduduk::query()->hidup()->findOrFail($this->pendudukId);
        try {
            $surat = $alur->buatLangsung($penduduk, $jenis, $this->isian, $user);
        } catch (DomainException $e) {
            $this->dispatch('dk-toast', message: $e->getMessage(), type: 'danger');

            return;
        }
        $this->dispatch('dk-toast', message: __('desa::desa.surat.pesan_dibuat', ['nomor' => (string) $surat->nomor]), type: 'success');
        $this->dispatch('dk-form-saved');
        $this->dispatch('dk-drawer-close', name: 'desa-surat-baru');
        $this->open();
    }

    public function render(): View
    {
        $q = trim($this->cari);
        $hasil = collect();
        if (mb_strlen($q) >= 3) {
            $digit = Penduduk::digit($q);
            $hasil = Penduduk::query()->hidup()
                ->when(strlen($digit) === 16, fn ($x) => $x->nik($digit), fn ($x) => $x->whereLike('nama', '%'.$q.'%'))
                ->orderBy('nama')->limit(8)->get();
        }

        return view('desa::admin.surat-baru', [
            'hasil' => $hasil,
            'penduduk' => $this->pendudukId !== null ? Penduduk::query()->find($this->pendudukId) : null,
            'jenisOpsi' => JenisSurat::query()->aktif()->orderBy('urutan')->orderBy('nama')->pluck('nama', 'id')->all(),
            'jenis' => $this->jenisId !== null ? JenisSurat::query()->find($this->jenisId) : null,
        ]);
    }
}

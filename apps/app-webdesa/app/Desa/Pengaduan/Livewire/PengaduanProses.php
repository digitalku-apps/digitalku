<?php

declare(strict_types=1);

namespace App\Desa\Pengaduan\Livewire;

use App\Desa\Pengaduan\Alur;
use App\Desa\Pengaduan\Models\Pengaduan;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Drawer to read a complaint and answer it: status, response, public listing (spec 50 §11). */
class PengaduanProses extends Component
{
    #[Locked]
    public ?int $pengaduanId = null;

    public string $status = Pengaduan::BARU;

    public string $tanggapan = '';

    public bool $publik = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('desa.pengaduan.view') ?? false, 403);
    }

    /** @param  array<string, mixed>  $params */
    public function open(array $params = []): void
    {
        $p = Pengaduan::query()->findOrFail((int) ($params['id'] ?? 0));
        $this->pengaduanId = $p->id;
        // Opening a new complaint does not change it; staff pick "diproses" themselves.
        $this->status = $p->status;
        $this->tanggapan = (string) $p->tanggapan;
        $this->publik = $p->publik;
        $this->resetErrorBag();
    }

    public function simpan(Alur $alur): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->can('desa.pengaduan.update'), 403);
        $t = fn (string $k) => __('desa::desa.pengaduan.'.$k);
        $this->validate([
            'status' => ['required', Rule::in(Pengaduan::STATUS)],
            'tanggapan' => ['nullable', 'string', 'max:5000', Rule::requiredIf(in_array($this->status, [Pengaduan::SELESAI, Pengaduan::DITOLAK], true))],
            'publik' => ['boolean'],
        ], ['tanggapan.required' => $t('tanggapan_wajib')], ['status' => $t('status'), 'tanggapan' => $t('tanggapan'), 'publik' => $t('publik')]);

        $alur->tanggapi($this->pengaduan(), $user, $this->status, $this->tanggapan, $this->publik);
        $this->dispatch('dk-toast', message: $t('disimpan'), type: 'success');
        $this->dispatch('dk-form-saved');
    }

    private function pengaduan(): Pengaduan
    {
        return Pengaduan::query()->with('petugas')->findOrFail($this->pengaduanId ?? 0);
    }

    public function render(): View
    {
        return view('desa::admin.pengaduan-proses', ['pengaduan' => $this->pengaduanId !== null ? $this->pengaduan() : null]);
    }
}

<?php

declare(strict_types=1);

namespace App\Desa\Penduduk\Livewire;

use App\Desa\Penduduk\Models\Penduduk;
use Digitalku\Core\Audit\Audit;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Masked NIK/KK on the resident page; revealing them is logged in the audit trail. */
class NikPenduduk extends Component
{
    #[Locked]
    public int $pendudukId;

    public bool $terbuka = false;

    public function mount(int $pendudukId): void
    {
        abort_unless(auth()->user()?->can('desa.penduduk.view') ?? false, 403);
        $this->pendudukId = $pendudukId;
    }

    public function tampilkan(): void
    {
        abort_unless(auth()->user()?->can('desa.penduduk.view') ?? false, 403);
        $p = Penduduk::query()->findOrFail($this->pendudukId);
        Audit::record('desa.penduduk.lihat_nik', $p->auditLogName(), $p, [], [], auth()->user());
        $this->terbuka = true;
    }

    public function render(): View
    {
        $p = Penduduk::query()->findOrFail($this->pendudukId);

        return view('desa::admin.penduduk-nik', [
            'nik' => $this->terbuka ? $p->nik : $p->nikSamar(),
            'kk' => $p->no_kk === null ? null : ($this->terbuka ? $p->no_kk : Penduduk::samar($p->no_kk)),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Siakad\Krs\Livewire;

use App\Siakad\Krs\Akses;
use App\Siakad\Krs\KrsException;
use App\Siakad\Krs\KrsService;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Krs\Periode;
use App\Siakad\Nilai\Rekap;
use App\Siakad\Perkuliahan\Models\Kelas;
use Closure;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One KRS: the student fills and submits it, the advisor approves or returns it,
 * BAAK may change it at any time. Every action re-checks access (Akses).
 */
class KrsEditor extends Component
{
    #[Locked]
    public int $krsId;

    public string $catatan = '';

    public ?string $error = null;

    public function mount(int $krsId): void
    {
        $this->krsId = $krsId;
        abort_unless($this->akses()->canView(auth()->user(), $this->krs()), 403);
    }

    public function add(int $kelasId): void
    {
        $this->act(fn (Krs $krs, KrsService $service) => $service->add($krs, Kelas::withoutDataScope()->findOrFail($kelasId)), 'edit');
    }

    public function remove(int $detailId): void
    {
        $this->act(fn (Krs $krs, KrsService $service) => $service->remove($krs, $detailId), 'edit');
    }

    public function submit(): void
    {
        $this->act(fn (Krs $krs, KrsService $service) => $service->submit($krs), 'owner', __('siakad::siakad.krs.submitted'));
    }

    public function withdraw(): void
    {
        $this->act(fn (Krs $krs, KrsService $service) => $service->withdraw($krs), 'owner', __('siakad::siakad.krs.withdrawn'));
    }

    public function reopen(): void
    {
        $this->act(fn (Krs $krs, KrsService $service) => $service->reopen($krs), 'owner', __('siakad::siakad.krs.reopened'));
    }

    public function approve(): void
    {
        $this->act(fn (Krs $krs, KrsService $service) => $service->approve($krs, auth()->user(), $this->catatan), 'decide', __('siakad::siakad.krs.approved'));
    }

    public function returnKrs(): void
    {
        $this->act(fn (Krs $krs, KrsService $service) => $service->return($krs, auth()->user(), $this->catatan), 'decide', __('siakad::siakad.krs.returned'));
    }

    /** @param  Closure(Krs, KrsService): mixed  $action */
    private function act(Closure $action, string $ability, ?string $done = null): void
    {
        $krs = $this->krs();
        $user = auth()->user();
        $allowed = match ($ability) {
            'edit' => $this->akses()->canEdit($user, $krs),
            'owner' => $this->akses()->isOwner($user, $krs) || $this->akses()->isManager($user, $krs),
            'decide' => $this->akses()->canDecide($user, $krs),
            default => false,
        };
        abort_unless($allowed, 403);

        $this->error = null;
        try {
            $action($krs, app(KrsService::class));
        } catch (KrsException $e) {
            $this->error = $e->getMessage();

            return;
        }

        if ($done !== null) {
            $this->catatan = '';
            $this->dispatch('dk-toast', message: $done, type: 'success');
        }
    }

    public function render(): View
    {
        $krs = $this->krs()->load(['detail.kelas.jadwal.ruang', 'detail.kelas.dosen', 'detail.mataKuliah', 'semester', 'mahasiswa.prodi', 'dosenWali']);
        $user = auth()->user();
        $akses = $this->akses();
        $canEdit = $akses->canEdit($user, $krs);
        $mahasiswa = $krs->mahasiswa;

        return view('siakad::livewire.krs-editor', [
            'krs' => $krs,
            'total' => $krs->detail->sum('sks'),
            'canEdit' => $canEdit,
            'isOwner' => $akses->isOwner($user, $krs),
            'isManager' => $akses->isManager($user, $krs),
            'canDecide' => $akses->canDecide($user, $krs),
            'periodeOpen' => $krs->semester !== null && Periode::open($krs->semester),
            'revisiOpen' => $krs->semester !== null && Periode::revisi($krs->semester),
            'ditawarkan' => $canEdit ? app(KrsService::class)->ditawarkan($krs) : collect(),
            'diambil' => $krs->detail->pluck('mata_kuliah_id')->all(),
            'rekap' => $mahasiswa !== null ? app(Rekap::class)->ipk($mahasiswa) : ['ipk' => null, 'sks' => 0],
            'semesterKe' => $mahasiswa !== null && $krs->semester !== null ? app(KrsService::class)->semesterKe($mahasiswa, $krs->semester) : null,
        ]);
    }

    private function krs(): Krs
    {
        return Krs::withoutDataScope()->findOrFail($this->krsId);
    }

    private function akses(): Akses
    {
        return app(Akses::class);
    }
}

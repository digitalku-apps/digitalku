<?php

declare(strict_types=1);

namespace App\Siakad\Krs\Livewire;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Krs\Akses;
use App\Siakad\Krs\KrsException;
use App\Siakad\Krs\KrsService;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Mahasiswa;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The advisor's students and their KRS for a term; bulk approve (spec 20 §7). */
class Perwalian extends Component
{
    #[Url]
    public string $semester = '';

    #[Url]
    public string $status = '';

    /** @var list<string> selected KRS ids */
    public array $selected = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.krs.approve') ?? false, 403);
        if ($this->semester === '') {
            $this->semester = (string) Semester::active()?->id;
        }
    }

    public function approveSelected(): void
    {
        $akses = app(Akses::class);
        $service = app(KrsService::class);
        $user = auth()->user();
        $done = 0;

        foreach (Krs::withoutDataScope()->whereKey(array_map('intval', $this->selected))->get() as $krs) {
            abort_unless($akses->isWali($user, $krs), 403);
            try {
                $service->approve($krs, $user, null);
                $done++;
            } catch (KrsException) {
                // already decided — skip
            }
        }

        $this->selected = [];
        $this->dispatch('dk-toast', message: __('siakad::siakad.krs.bulk_approved', ['count' => $done]), type: 'success');
    }

    public function render(): View
    {
        $dosen = app(Akses::class)->dosenOf(auth()->user());
        $semesterId = (int) $this->semester;
        $students = $dosen === null ? collect() : Mahasiswa::withoutDataScope()->where('dosen_wali_id', $dosen->id)
            ->whereIn('status', ['aktif', 'cuti'])->orderBy('angkatan')->orderBy('nim')->get();
        $krs = Krs::withoutDataScope()->where('semester_id', $semesterId)->whereIn('mahasiswa_id', $students->pluck('id'))
            ->withSum('detail', 'sks')->get()->keyBy('mahasiswa_id');

        $rows = $students->map(fn (Mahasiswa $m) => ['mahasiswa' => $m, 'krs' => $krs->get($m->id)])
            ->filter(fn (array $r) => $this->status === '' || ($r['krs'] instanceof Krs ? $r['krs']->status : 'belum') === $this->status)->values();

        return view('siakad::livewire.perwalian', [
            'dosen' => $dosen,
            'rows' => $rows,
            'semesters' => Semester::options(),
            'waiting' => $krs->where('status', Krs::DIAJUKAN)->count(),
        ]);
    }
}

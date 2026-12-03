<?php

declare(strict_types=1);

namespace App\Siakad\Edom\Livewire;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Edom\Edom;
use App\Siakad\Edom\Models\Pertanyaan;
use App\Siakad\Krs\Akses;
use App\Siakad\Perkuliahan\Models\Kelas;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * EDOM results. Staff with siakad.edom.view: every class within their data
 * scope; lecturers (siakad.edom.hasil): their own classes only.
 */
class EdomHasil extends Component
{
    #[Url]
    public string $semester = '';

    public string $buka = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user !== null && ($user->can('siakad.edom.view') || $user->can('siakad.edom.hasil')), 403);
        if ($this->semester === '') {
            $this->semester = (string) Semester::active()?->id;
        }
    }

    public function toggle(string $pair): void
    {
        $this->buka = $this->buka === $pair ? '' : $pair;
    }

    public function render(): View
    {
        $user = auth()->user();
        $semester = Semester::query()->find((int) $this->semester);
        $staff = (bool) $user?->can('siakad.edom.view');
        $dosen = $staff ? null : app(Akses::class)->dosenOf($user);

        $rows = collect();
        if ($semester !== null && ($staff || $dosen !== null)) {
            $kelasIds = $staff ? Kelas::query()->where('semester_id', $semester->id)->pluck('id')->map(fn ($id) => (int) $id)->all() : null;
            $rows = app(Edom::class)->hasil($semester, $kelasIds, $dosen?->id);
        }

        return view('siakad::livewire.edom-hasil', [
            'rows' => $rows,
            'staff' => $staff,
            'semesters' => Semester::options(),
            'pertanyaan' => Pertanyaan::query()->orderBy('urutan')->orderBy('id')->get()->keyBy('id'),
            'minimal' => Edom::minimalResponden(),
        ]);
    }
}

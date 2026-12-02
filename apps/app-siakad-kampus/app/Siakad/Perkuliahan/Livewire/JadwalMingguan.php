<?php

declare(strict_types=1);

namespace App\Siakad\Perkuliahan\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Ruang;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Perkuliahan\Models\Jadwal;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Weekly timetable of a term, filtered by program, lecturer or room. */
class JadwalMingguan extends Component
{
    #[Url]
    public string $semester = '';

    #[Url]
    public string $prodi = '';

    #[Url]
    public string $dosen = '';

    #[Url]
    public string $ruang = '';

    public function mount(): void
    {
        if ($this->semester === '') {
            $this->semester = (string) Semester::active()?->id;
        }
    }

    public function render(): View
    {
        $slots = Jadwal::forTimetable($this->filters());

        return view('siakad::livewire.jadwal-mingguan', [
            'days' => $slots->groupBy('hari')->sortKeys(),
            'count' => $slots->count(),
            'semesters' => Semester::options(),
            'prodis' => Prodi::options(),
            'dosens' => Dosen::options(),
            'ruangs' => Ruang::query()->orderBy('kode')->pluck('kode', 'id')->all(),
            'printUrl' => route('dk.siakad.admin.jadwal.cetak', array_filter($this->filters())),
        ]);
    }

    /** @return array{semester: string, prodi: string, dosen: string, ruang: string} */
    private function filters(): array
    {
        return ['semester' => $this->semester, 'prodi' => $this->prodi, 'dosen' => $this->dosen, 'ruang' => $this->ruang];
    }
}

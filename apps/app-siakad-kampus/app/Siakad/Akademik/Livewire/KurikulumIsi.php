<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Livewire;

use App\Siakad\Akademik\Models\Kurikulum;
use App\Siakad\Akademik\Models\MataKuliah;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Courses of one curriculum, grouped by semester. */
class KurikulumIsi extends Component
{
    #[Locked]
    public int $kurikulumId;

    /** @var list<string> */
    public array $mataKuliah = [];

    public int $semester = 1;

    public bool $wajib = true;

    public function mount(int $kurikulumId): void
    {
        $this->kurikulumId = $kurikulumId;
        $this->kurikulum(); // 404 outside the user's scope
    }

    public function add(): void
    {
        abort_unless($this->canEdit(), 403);
        $kurikulum = $this->kurikulum();
        $available = array_keys($this->available($kurikulum));

        $this->validate([
            'mataKuliah' => ['required', 'array', 'min:1'],
            'mataKuliah.*' => ['in:'.implode(',', $available ?: [0])],
            'semester' => ['required', 'integer', 'min:1', 'max:14'],
        ], attributes: ['mataKuliah' => __('siakad::siakad.matakuliah.title'), 'semester' => __('siakad::siakad.kurikulum.semester')]);

        foreach ($this->mataKuliah as $id) {
            $kurikulum->mataKuliah()->attach((int) $id, ['semester' => $this->semester, 'wajib' => $this->wajib]);
        }

        $this->dispatch('dk-toast', message: __('siakad::siakad.kurikulum.added', ['count' => count($this->mataKuliah)]), type: 'success');
        $this->reset('mataKuliah');
    }

    public function remove(int $mataKuliahId): void
    {
        abort_unless($this->canEdit(), 403);
        $this->kurikulum()->mataKuliah()->detach($mataKuliahId);
    }

    public function move(int $mataKuliahId, int $semester): void
    {
        abort_unless($this->canEdit() && $semester >= 1 && $semester <= 14, 403);
        DB::table('sia_kurikulum_mk')->where('kurikulum_id', $this->kurikulumId)->where('mata_kuliah_id', $mataKuliahId)->update(['semester' => $semester]);
    }

    public function render(): View
    {
        $kurikulum = $this->kurikulum();
        $courses = $kurikulum->mataKuliah()->orderBy('kode')->get()->groupBy(fn (MataKuliah $mk) => (int) $mk->pivot?->getAttribute('semester'))->sortKeys();

        return view('siakad::livewire.kurikulum-isi', [
            'kurikulum' => $kurikulum,
            'semesters' => $courses,
            'available' => $this->canEdit() ? $this->available($kurikulum) : [],
            'canEdit' => $this->canEdit(),
        ]);
    }

    /** @return array<int, string> courses of the program not yet in the curriculum */
    private function available(Kurikulum $kurikulum): array
    {
        $taken = $kurikulum->mataKuliah()->pluck('sia_mata_kuliah.id')->all();

        return MataKuliah::query()->where('prodi_id', $kurikulum->prodi_id)->where('aktif', true)->whereNotIn('id', $taken)
            ->orderBy('kode')->get()->mapWithKeys(fn (MataKuliah $mk) => [$mk->id => $mk->label().' · '.$mk->sks.' SKS'])->all();
    }

    private function kurikulum(): Kurikulum
    {
        return Kurikulum::query()->findOrFail($this->kurikulumId); // scoped by program
    }

    private function canEdit(): bool
    {
        return auth()->user()?->can('siakad.kurikulum.update') ?? false;
    }
}

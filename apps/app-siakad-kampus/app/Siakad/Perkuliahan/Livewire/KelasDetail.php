<?php

declare(strict_types=1);

namespace App\Siakad\Perkuliahan\Livewire;

use App\Siakad\Akademik\Models\Ruang;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Perkuliahan\Models\Jadwal;
use App\Siakad\Perkuliahan\Models\Kelas;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Lecturers and weekly slots of one class, with clash checks (spec 20 §6). */
class KelasDetail extends Component
{
    #[Locked]
    public int $kelasId;

    public string $dosenId = '';

    public int $rencana = 16;

    public string $hari = '1';

    public string $jamMulai = '07:30';

    public string $jamSelesai = '09:10';

    public string $ruangId = '';

    /** @var list<string> clashes of the last attempt */
    public array $clashes = [];

    public function mount(int $kelasId): void
    {
        $this->kelasId = $kelasId;
        $this->kelas(); // 404 outside the user's scope
        $this->rencana = (int) setting('akademik.perkuliahan.pertemuan', 16);
    }

    public function addDosen(): void
    {
        abort_unless($this->canEdit(), 403);
        $kelas = $this->kelas();
        $this->clashes = [];
        $this->validate([
            'dosenId' => ['required', Rule::in(array_map('strval', array_keys($this->availableDosen($kelas))))],
            'rencana' => ['required', 'integer', 'min:1', 'max:32'],
        ], attributes: ['dosenId' => __('siakad::siakad.kelas.dosen'), 'rencana' => __('siakad::siakad.kelas.rencana')]);

        // The new lecturer must be free at every slot of this class.
        foreach ($kelas->jadwal as $slot) {
            array_push($this->clashes, ...Jadwal::clashes($kelas, $slot->hari, $slot->jam_mulai, $slot->jam_selesai, null, $slot->id, [(int) $this->dosenId]));
        }
        if ($this->clashes !== []) {
            throw ValidationException::withMessages(['dosenId' => __('siakad::siakad.jadwal.clash_title')]);
        }

        $kelas->dosen()->attach((int) $this->dosenId, ['rencana_pertemuan' => $this->rencana]);
        $this->reset('dosenId');
    }

    public function updateRencana(int $dosenId, int $rencana): void
    {
        abort_unless($this->canEdit() && $rencana >= 1 && $rencana <= 32, 403);
        $this->kelas()->dosen()->updateExistingPivot($dosenId, ['rencana_pertemuan' => $rencana]);
    }

    public function removeDosen(int $dosenId): void
    {
        abort_unless($this->canEdit(), 403);
        $this->kelas()->dosen()->detach($dosenId);
    }

    public function addJadwal(): void
    {
        abort_unless($this->canEdit(), 403);
        $kelas = $this->kelas();
        $this->clashes = [];
        $this->validate([
            'hari' => ['required', Rule::in(array_map('strval', Jadwal::HARI))],
            'jamMulai' => ['required', 'date_format:H:i'],
            'jamSelesai' => ['required', 'date_format:H:i', 'after:jamMulai'],
            'ruangId' => ['nullable', Rule::exists('sia_ruang', 'id')->where('aktif', true)],
        ], attributes: [
            'hari' => __('siakad::siakad.jadwal.hari'), 'jamMulai' => __('siakad::siakad.jadwal.mulai'),
            'jamSelesai' => __('siakad::siakad.jadwal.selesai'), 'ruangId' => __('siakad::siakad.ruang.title'),
        ]);

        $ruang = $this->ruangId === '' ? null : (int) $this->ruangId;
        $this->clashes = Jadwal::clashes($kelas, (int) $this->hari, $this->jamMulai, $this->jamSelesai, $ruang);
        if ($this->clashes !== []) {
            throw ValidationException::withMessages(['jamMulai' => __('siakad::siakad.jadwal.clash_title')]);
        }

        $kelas->jadwal()->create([
            'hari' => (int) $this->hari, 'jam_mulai' => Jadwal::time($this->jamMulai),
            'jam_selesai' => Jadwal::time($this->jamSelesai), 'ruang_id' => $ruang,
        ]);
    }

    public function removeJadwal(int $jadwalId): void
    {
        abort_unless($this->canEdit(), 403);
        $this->kelas()->jadwal()->whereKey($jadwalId)->delete();
    }

    public function render(): View
    {
        $kelas = $this->kelas();
        $kelas->load(['dosen', 'jadwal.ruang', 'mataKuliah', 'semester']);

        return view('siakad::livewire.kelas-detail', [
            'kelas' => $kelas,
            'canEdit' => $this->canEdit(),
            'dosenOptions' => $this->canEdit() ? $this->availableDosen($kelas) : [],
            'ruangOptions' => Ruang::query()->where('aktif', true)->orderBy('kode')->get()
                ->mapWithKeys(fn (Ruang $r) => [$r->id => $r->kode.' · '.$r->nama.' ('.$r->kapasitas.')'])->all(),
        ]);
    }

    /** @return array<int, string> active lecturers not yet teaching this class */
    private function availableDosen(Kelas $kelas): array
    {
        return array_diff_key(Dosen::options(), array_flip($kelas->dosen->pluck('id')->all()));
    }

    private function kelas(): Kelas
    {
        return Kelas::query()->findOrFail($this->kelasId);
    }

    private function canEdit(): bool
    {
        return auth()->user()?->can('siakad.kelas.update') ?? false;
    }
}

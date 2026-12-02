<?php

declare(strict_types=1);

namespace App\Siakad\Nilai\Livewire;

use App\Siakad\Akademik\Skala;
use App\Siakad\Krs\Models\KrsDetail;
use App\Siakad\Nilai\Akses;
use App\Siakad\Nilai\NilaiException;
use App\Siakad\Nilai\Penilaian;
use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Presensi\Kehadiran;
use Closure;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Grade sheet of one class: components, scores, lock & publish, unlock (spec 20 §9). */
class NilaiKelas extends Component
{
    #[Locked]
    public int $kelasId;

    /** @var array<int|string, array<int|string, string>> detail id → component id → score */
    public array $nilai = [];

    /** @var list<array{nama: string, bobot: string, sumber: string}> */
    public array $komponenForm = [];

    public bool $editKomponen = false;

    public string $alasan = '';

    public ?string $error = null;

    public function mount(int $kelasId): void
    {
        $this->kelasId = $kelasId;
        $kelas = $this->kelas();
        abort_unless($this->akses()->canView(auth()->user(), $kelas), 403);
        $this->loadScores();
    }

    public function startKomponen(): void
    {
        $this->guardEdit();
        $this->komponenForm = app(Penilaian::class)->komponen($this->kelas())
            ->map(fn ($k) => ['nama' => $k->nama, 'bobot' => $k->persen(), 'sumber' => (string) $k->sumber])->values()->all();
        $this->editKomponen = true;
    }

    public function addKomponen(): void
    {
        $this->komponenForm[] = ['nama' => '', 'bobot' => '', 'sumber' => ''];
    }

    public function removeKomponen(int $i): void
    {
        unset($this->komponenForm[$i]);
        $this->komponenForm = array_values($this->komponenForm);
    }

    public function saveKomponen(): void
    {
        $this->act(function (Kelas $kelas, Penilaian $p) {
            $p->setKomponen($kelas, array_map(fn ($r) => ['nama' => $r['nama'], 'bobot' => $r['bobot'], 'sumber' => $r['sumber'] ?: null], $this->komponenForm));
            $this->editKomponen = false;
            $this->loadScores();
        }, 'edit', __('siakad::siakad.nilai.components_saved'));
    }

    public function save(): void
    {
        $this->act(fn (Kelas $kelas, Penilaian $p) => $p->simpan($kelas, $this->nilai), 'edit', __('siakad::siakad.nilai.saved'));
        $this->loadScores();
    }

    public function lock(): void
    {
        $this->act(function (Kelas $kelas, Penilaian $p) {
            $p->simpan($kelas, $this->nilai);
            $p->kunci($kelas, auth()->user());
        }, 'edit', __('siakad::siakad.nilai.locked'));
        $this->loadScores();
    }

    public function unlock(): void
    {
        $this->act(fn (Kelas $kelas, Penilaian $p) => $p->bukaKunci($kelas, auth()->user(), $this->alasan), 'unlock', __('siakad::siakad.nilai.unlocked'));
        $this->alasan = '';
    }

    /** @param  Closure(Kelas, Penilaian): mixed  $action */
    private function act(Closure $action, string $ability, string $done): void
    {
        $kelas = $this->kelas();
        $allowed = $ability === 'unlock' ? $this->akses()->canUnlock(auth()->user(), $kelas) : $this->akses()->canEdit(auth()->user(), $kelas);
        abort_unless($allowed, 403);
        $this->error = null;
        try {
            $action($kelas, app(Penilaian::class));
        } catch (NilaiException $e) {
            $this->error = $e->getMessage();

            return;
        }
        $this->dispatch('dk-toast', message: $done, type: 'success');
    }

    private function guardEdit(): void
    {
        abort_unless($this->akses()->canEdit(auth()->user(), $this->kelas()), 403);
    }

    private function loadScores(): void
    {
        $scores = app(Penilaian::class)->scores($this->kelas());
        $this->nilai = [];
        foreach ($scores as $detail => $byKomponen) {
            foreach ($byKomponen as $komponen => $value) {
                $this->nilai[$detail][$komponen] = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
            }
        }
    }

    public function render(): View
    {
        $kelas = $this->kelas()->load(['mataKuliah', 'semester']);
        $penilaian = app(Penilaian::class);
        $kehadiran = app(Kehadiran::class);
        $canEdit = $this->akses()->canEdit(auth()->user(), $kelas);
        $komponen = $canEdit ? $penilaian->komponen($kelas) : $kelas->komponen()->get();
        $rows = $penilaian->peserta($kelas)->map(function (KrsDetail $d) use ($kelas, $komponen, $penilaian, $kehadiran) {
            $values = [];
            foreach ($komponen as $k) {
                $raw = $this->nilai[$d->id][$k->id] ?? '';
                $values[$k->id] = $k->sumber === 'presensi' ? $penilaian->nilaiPresensi($kelas, $d) : (is_numeric(str_replace(',', '.', $raw)) ? (float) str_replace(',', '.', $raw) : null);
            }
            $m = $d->krs?->mahasiswa;

            return [
                'detail' => $d, 'mahasiswa' => $m, 'values' => $values,
                'preview' => $penilaian->hitung($kelas, $komponen, $values),
                'syarat' => $m === null || $kehadiran->memenuhiSyaratUjian($m, $kelas),
                'persen' => $m === null ? null : $kehadiran->persen($m, $kelas),
            ];
        });

        return view('siakad::livewire.nilai-kelas', [
            'kelas' => $kelas,
            'komponen' => $komponen,
            'rows' => $rows,
            'canEdit' => $canEdit,
            'canUnlock' => $this->akses()->canUnlock(auth()->user(), $kelas),
            'canEditKomponen' => $canEdit && ! $penilaian->hasScores($kelas),
            'skala' => Skala::untuk($kelas->prodi_id),
            'minimal' => Kehadiran::minimal(),
        ]);
    }

    private function kelas(): Kelas
    {
        return Kelas::withoutDataScope()->findOrFail($this->kelasId);
    }

    private function akses(): Akses
    {
        return app(Akses::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Siakad\Presensi\Livewire;

use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Presensi\Akses;
use App\Siakad\Presensi\Kehadiran;
use App\Siakad\Presensi\Models\Pertemuan;
use App\Siakad\Presensi\Models\Presensi;
use Digitalku\Core\Audit\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Meetings, attendance entry and recap of one class (spec 20 §8). */
class PresensiKelas extends Component
{
    #[Locked]
    public int $kelasId;

    #[Url(as: 'p')]
    public ?int $pertemuanId = null;

    public bool $creating = false;

    /** @var array{ke: int|string, jenis: string, tanggal: string, topik: string, catatan: string} */
    public array $baru = ['ke' => 1, 'jenis' => 'kuliah', 'tanggal' => '', 'topik' => '', 'catatan' => ''];

    /** @var array<int|string, string> mahasiswa id → status */
    public array $status = [];

    /** @var array<int|string, string> mahasiswa id → note */
    public array $keterangan = [];

    public function mount(int $kelasId): void
    {
        $this->kelasId = $kelasId;
        abort_unless(app(Akses::class)->canView(auth()->user(), $this->kelas()), 403);
        if ($this->pertemuanId !== null) {
            $this->select($this->pertemuanId);
        }
    }

    public function startCreate(): void
    {
        $this->authorizeEdit();
        $this->creating = true;
        $this->baru = ['ke' => (int) Pertemuan::query()->where('kelas_id', $this->kelasId)->max('ke') + 1, 'jenis' => 'kuliah',
            'tanggal' => now()->toDateString(), 'topik' => '', 'catatan' => ''];
    }

    /** Open a meeting: minutes + everyone present by default. */
    public function create(): void
    {
        $kelas = $this->authorizeEdit();
        $this->validate([
            'baru.ke' => ['required', 'integer', 'min:1', 'max:32', Rule::unique('sia_pertemuan', 'ke')->where('kelas_id', $kelas->id)],
            'baru.jenis' => ['required', Rule::in(Pertemuan::JENIS)],
            'baru.tanggal' => ['required', 'date'],
            'baru.topik' => ['required', 'string', 'max:255'],
            'baru.catatan' => ['nullable', 'string', 'max:2000'],
        ], attributes: [
            'baru.ke' => __('siakad::siakad.presensi.ke'), 'baru.jenis' => __('siakad::siakad.presensi.jenis'),
            'baru.tanggal' => __('siakad::siakad.presensi.tanggal'), 'baru.topik' => __('siakad::siakad.presensi.topik'),
        ]);

        $pertemuan = DB::transaction(function () use ($kelas) {
            $user = auth()->user();
            $dosenId = $user === null ? null : DB::table('sia_dosen')->where('user_id', $user->getKey())->value('id');
            $pertemuan = Pertemuan::query()->create([
                'kelas_id' => $kelas->id, 'ke' => (int) $this->baru['ke'], 'jenis' => $this->baru['jenis'], 'tanggal' => $this->baru['tanggal'],
                'topik' => trim($this->baru['topik']), 'catatan' => trim($this->baru['catatan']) ?: null,
                'dosen_id' => $dosenId, 'user_id' => $user?->getKey(),
            ]);
            foreach (app(Kehadiran::class)->peserta($kelas) as $m) {
                $pertemuan->presensi()->create(['mahasiswa_id' => $m->id, 'status' => 'hadir']);
            }

            return $pertemuan;
        });

        $this->creating = false;
        $this->select($pertemuan->id);
        $this->dispatch('dk-toast', message: __('siakad::siakad.presensi.opened', ['ke' => $pertemuan->ke]), type: 'success');
    }

    public function select(int $id): void
    {
        $pertemuan = $this->pertemuan($id);
        $this->pertemuanId = $pertemuan->id;
        $this->creating = false;
        $rows = $pertemuan->presensi()->get()->keyBy('mahasiswa_id');
        $this->status = [];
        $this->keterangan = [];
        foreach (app(Kehadiran::class)->peserta($this->kelas()) as $m) {
            $this->status[$m->id] = (string) ($rows->get($m->id)->status ?? 'hadir');
            $this->keterangan[$m->id] = (string) ($rows->get($m->id)->keterangan ?? '');
        }
    }

    /** The self check-in session closed (module-attendance): reload the statuses it changed. */
    #[On('dk-attendance-closed')]
    public function refreshAfterCheckIn(): void
    {
        if ($this->pertemuanId !== null) {
            $this->select($this->pertemuanId);
        }
    }

    public function allPresent(): void
    {
        $this->authorizeEdit();
        $this->status = array_map(fn () => 'hadir', $this->status);
    }

    public function save(): void
    {
        $kelas = $this->authorizeEdit();
        $pertemuan = $this->pertemuan((int) $this->pertemuanId);
        $this->validate([
            'status.*' => ['required', Rule::in(Presensi::STATUS)],
            'keterangan.*' => ['nullable', 'string', 'max:255'],
        ]);

        $peserta = app(Kehadiran::class)->peserta($kelas)->pluck('id')->all();
        DB::transaction(function () use ($pertemuan, $peserta) {
            foreach ($peserta as $id) {
                Presensi::query()->updateOrCreate(
                    ['pertemuan_id' => $pertemuan->id, 'mahasiswa_id' => $id],
                    ['status' => $this->status[$id] ?? 'hadir', 'keterangan' => trim($this->keterangan[$id] ?? '') ?: null],
                );
            }
        });
        Audit::record('siakad.presensi.saved', log: 'siakad', subject: $pertemuan);
        $this->dispatch('dk-toast', message: __('siakad::siakad.presensi.saved'), type: 'success');
    }

    public function deletePertemuan(int $id): void
    {
        $this->authorizeEdit();
        $pertemuan = $this->pertemuan($id);
        Audit::record('siakad.presensi.meeting_deleted', log: 'siakad', subject: $pertemuan, properties: ['ke' => $pertemuan->ke, 'topik' => $pertemuan->topik]);
        $pertemuan->delete();
        if ($this->pertemuanId === $id) {
            $this->pertemuanId = null;
            $this->status = [];
        }
    }

    public function render(): View
    {
        $kelas = $this->kelas()->load(['mataKuliah', 'semester', 'dosen']);
        $kehadiran = app(Kehadiran::class);
        $rekap = $kehadiran->rekap($kelas);
        $pertemuan = Pertemuan::query()->where('kelas_id', $kelas->id)->withCount(['presensi as hadir_count' => fn ($q) => $q->where('status', 'hadir')])
            ->orderBy('ke')->get();
        $persen = $rekap->pluck('persen')->filter(fn ($p) => $p !== null);

        return view('siakad::livewire.presensi-kelas', [
            'kelas' => $kelas,
            'canEdit' => app(Akses::class)->canEdit(auth()->user(), $kelas),
            'selfCheckIn' => auth()->user()?->can('attendance.sessions.host') ?? false,
            'pertemuan' => $pertemuan,
            'selected' => $this->pertemuanId !== null ? $pertemuan->firstWhere('id', $this->pertemuanId) : null,
            'rekap' => $rekap,
            'peserta' => $rekap->pluck('mahasiswa'),
            'rencana' => $kehadiran->rencana($kelas),
            'rata' => $persen->isEmpty() ? null : round((float) $persen->avg(), 1),
            'minimal' => Kehadiran::minimal(),
        ]);
    }

    private function authorizeEdit(): Kelas
    {
        $kelas = $this->kelas();
        abort_unless(app(Akses::class)->canEdit(auth()->user(), $kelas), 403);

        return $kelas;
    }

    private function kelas(): Kelas
    {
        return Kelas::withoutDataScope()->findOrFail($this->kelasId);
    }

    private function pertemuan(int $id): Pertemuan
    {
        return Pertemuan::query()->where('kelas_id', $this->kelasId)->findOrFail($id);
    }
}

<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Keuangan\Models\Tarif;
use App\Siakad\Keuangan\Penagihan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Component;

/** Bulk billing per term: choose, preview (count & total), then create. */
class TagihanMassal extends Component
{
    public string $semesterId = '';

    public string $jenis = 'ukt';

    public string $prodiId = '';

    public string $jatuhTempo = '';

    public bool $preview = false;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.tagihan.create') ?? false, 403);
        $this->semesterId = (string) Semester::active()?->id;
        $this->jatuhTempo = now()->addDays((int) setting('akademik.keuangan.jatuh_tempo_hari', 30))->toDateString();
    }

    public function updated(): void
    {
        $this->preview = false;
    }

    public function showPreview(): void
    {
        $this->validateInput();
        $this->preview = true;
    }

    public function create(): void
    {
        abort_unless(auth()->user()?->can('siakad.tagihan.create') ?? false, 403);
        $this->validateInput();
        $count = app(Penagihan::class)->buatMassal($this->semester(), $this->jenis, Carbon::parse($this->jatuhTempo), auth()->user(), $this->prodi());
        $this->preview = false;
        $this->dispatch('dk-toast', message: __('siakad::siakad.keuangan.bulk_done', ['count' => $count]), type: 'success');
    }

    private function validateInput(): void
    {
        $this->validate([
            'semesterId' => ['required', 'in:'.implode(',', array_keys(Semester::options()))],
            'jenis' => ['required', 'in:'.implode(',', Tarif::JENIS)],
            'prodiId' => ['nullable', 'in:'.implode(',', array_keys(Prodi::options()))],
            'jatuhTempo' => ['required', 'date'],
        ], [], ['semesterId' => __('siakad::siakad.semester.title'), 'jatuhTempo' => __('siakad::siakad.keuangan.due')]);
    }

    private function semester(): Semester
    {
        return Semester::query()->findOrFail((int) $this->semesterId);
    }

    private function prodi(): ?int
    {
        return $this->prodiId === '' ? null : (int) $this->prodiId;
    }

    public function render(): View
    {
        $rows = $this->preview ? app(Penagihan::class)->pratinjau($this->semester(), $this->jenis, auth()->user(), $this->prodi()) : collect();
        $baru = $rows->filter(fn ($r) => ! $r['sudah'] && $r['tarif'] !== null && $r['total'] > 0);

        return view('siakad::livewire.tagihan-massal', [
            'semesters' => Semester::options(), 'prodis' => Prodi::options(), 'rows' => $rows, 'baru' => $baru,
            'tanpaTarif' => $rows->filter(fn ($r) => $r['tarif'] === null)->count(), 'sudah' => $rows->where('sudah', true)->count(),
        ]);
    }
}

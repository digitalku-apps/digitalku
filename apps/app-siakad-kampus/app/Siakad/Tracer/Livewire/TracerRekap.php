<?php

declare(strict_types=1);

namespace App\Siakad\Tracer\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Tracer\Rekap;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Tracer study indicators (response rate, absorption, waiting time, field relevance) per program and graduation year. */
class TracerRekap extends Component
{
    #[Url]
    public string $prodi = '';

    #[Url]
    public string $tahun = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.tracer.view') ?? false, 403);
    }

    public function render(): View
    {
        return view('siakad::livewire.tracer-rekap', [
            'r' => app(Rekap::class)->hitung($this->prodi !== '' ? (int) $this->prodi : null, $this->tahun !== '' ? (int) $this->tahun : null),
            'prodiOptions' => Prodi::options(),
            'tahunOptions' => Mahasiswa::query()->where('status', 'lulus')->whereNotNull('tanggal_lulus')->pluck('tanggal_lulus')
                ->map(fn ($d) => (int) substr((string) $d, 0, 4))->unique()->sortDesc()->values()->all(),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\News\Laporan\Livewire;

use App\News\Laporan\Laporan;
use App\News\Situs\Portal;
use Digitalku\Modules\ImportExport\Files\Spreadsheet;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Newsroom reports page: period filter, one tab per report, XLSX export of the open tab.
 * The ads role ("news.laporan.iklan" only) sees just the ads tab.
 */
class LaporanBerita extends Component
{
    public const TAB = ['ringkasan', 'penulis', 'rubrik', 'terpopuler', 'iklan'];

    #[Url]
    public string $tab = '';

    #[Url]
    public string $dari = '';

    #[Url]
    public string $sampai = '';

    public function mount(): void
    {
        abort_if($this->tabBoleh() === [], 403);
        $this->normalkan();
    }

    public function updated(): void
    {
        $this->normalkan();
    }

    public function pilihTab(string $tab): void
    {
        $this->tab = $tab;
        $this->normalkan();
    }

    public function periode(string $preset): void
    {
        $now = Carbon::now(Portal::zona());
        [$this->dari, $this->sampai] = match ($preset) {
            'hari' => [$now->toDateString(), $now->toDateString()],
            '7' => [$now->copy()->subDays(6)->toDateString(), $now->toDateString()],
            'bulan' => [$now->copy()->startOfMonth()->toDateString(), $now->toDateString()],
            'bulan_lalu' => [$now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            default => [$now->copy()->subDays(29)->toDateString(), $now->toDateString()],
        };
    }

    public function ekspor(Laporan $laporan): BinaryFileResponse
    {
        abort_unless(auth()->user()?->can('news.laporan.export') ?? false, 403);
        $this->normalkan();
        [$judul, $kolom, $baris] = $this->tabel($laporan);
        $path = tempnam(sys_get_temp_dir(), 'dk-laporan-').'.xlsx';
        app(Spreadsheet::class)->write($path, 'xlsx', [['name' => mb_substr($judul, 0, 31), 'headings' => $kolom, 'rows' => $baris]]);

        return response()->download($path, 'laporan-berita-'.$this->tab.'-'.$this->dari.'-'.$this->sampai.'.xlsx')->deleteFileAfterSend();
    }

    public function render(Laporan $laporan): View
    {
        [, $kolom, $baris] = $this->tabel($laporan);
        $data = $this->tab === 'ringkasan'
            ? ['ringkasan' => $laporan->ringkasan($this->dari, $this->sampai), 'harian' => $laporan->harian($this->dari, $this->sampai)]
            : [];

        return view('news::livewire.laporan', $data + [
            'kolom' => $kolom, 'baris' => $baris, 'tabs' => $this->tabBoleh(),
            'bisaEkspor' => auth()->user()?->can('news.laporan.export') ?? false,
        ]);
    }

    /** @return list<string> */
    private function tabBoleh(): array
    {
        $u = auth()->user();
        if ($u?->can('news.laporan.view') ?? false) {
            return self::TAB;
        }

        return $u?->can('news.laporan.iklan') ?? false ? ['iklan'] : [];
    }

    /**
     * Title, headings and rows of the open tab (shared by the page and the export).
     *
     * @return array{0: string, 1: list<string>, 2: list<list<string|int|float|null>>}
     */
    private function tabel(Laporan $laporan): array
    {
        $t = fn (string $k) => __('news::news.laporan.'.$k);
        [$d, $s] = [$this->dari, $this->sampai];

        return match ($this->tab) {
            'penulis' => [$t('tab_penulis'), [$t('penulis'), $t('terbit'), $t('pembaca'), $t('komentar')],
                array_map(fn ($r) => [$r['nama'], $r['terbit'], $r['pembaca'], $r['komentar']], $laporan->perPenulis($d, $s))],
            'rubrik' => [$t('tab_rubrik'), [$t('rubrik'), $t('terbit'), $t('pembaca')],
                array_map(fn ($r) => [$r['nama'], $r['terbit'], $r['pembaca']], $laporan->perRubrik($d, $s))],
            'terpopuler' => [$t('tab_terpopuler'), [$t('judul'), $t('rubrik'), $t('penulis'), $t('waktu_terbit'), $t('pembaca')],
                array_map(fn ($r) => [$r['judul'], $r['rubrik'], $r['penulis'], $r['terbit']?->copy()->timezone(Portal::zona())->format('Y-m-d H:i'), $r['pembaca']], $laporan->terpopuler($d, $s))],
            'iklan' => [$t('tab_iklan'), [$t('iklan'), $t('slot'), $t('tayang'), $t('klik'), $t('ctr')],
                array_map(fn ($r) => [$r['nama'], __('news::news.iklan.slot_'.$r['slot']), $r['tayang'], $r['klik'], $r['ctr'] === null ? null : $r['ctr'].'%'], $laporan->iklan($d, $s))],
            default => [$t('tab_ringkasan'), [$t('tanggal'), $t('terbit'), $t('pembaca')],
                array_map(fn ($r) => [$r['tanggal'], $r['terbit'], $r['pembaca']], $laporan->harian($d, $s))],
        };
    }

    /** Valid dates (default: last 30 days), at most a year, start before end; a tab the user may open. */
    private function normalkan(): void
    {
        $tz = Portal::zona();
        $valid = fn (string $x) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $x) === 1 && strtotime($x) !== false;
        $sampai = $valid($this->sampai) ? Carbon::parse($this->sampai, $tz) : Carbon::now($tz);
        $dari = $valid($this->dari) ? Carbon::parse($this->dari, $tz) : $sampai->copy()->subDays(29);
        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        if ($dari->diffInDays($sampai) > 366) {
            $dari = $sampai->copy()->subDays(366);
        }
        $this->dari = $dari->toDateString();
        $this->sampai = $sampai->toDateString();
        $boleh = $this->tabBoleh();
        $this->tab = in_array($this->tab, $boleh, true) ? $this->tab : ($boleh[0] ?? 'ringkasan');
    }
}

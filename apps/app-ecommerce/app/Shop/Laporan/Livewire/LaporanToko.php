<?php

declare(strict_types=1);

namespace App\Shop\Laporan\Livewire;

use App\Shop\Laporan\Laporan;
use Digitalku\Modules\ImportExport\Files\Spreadsheet;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Store reports page: period + channel filter, one tab per report, XLSX export of the open tab. */
class LaporanToko extends Component
{
    public const TAB = ['penjualan', 'produk', 'kategori', 'kupon', 'shift', 'stok'];

    #[Url]
    public string $tab = 'penjualan';

    #[Url]
    public string $dari = '';

    #[Url]
    public string $sampai = '';

    #[Url]
    public string $kanal = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('shop.laporan.view') ?? false, 403);
        $this->normalkan();
    }

    public function updated(): void
    {
        $this->normalkan();
    }

    public function pilihTab(string $tab): void
    {
        $this->tab = in_array($tab, self::TAB, true) ? $tab : 'penjualan';
    }

    public function periode(string $preset): void
    {
        $now = Carbon::now(Laporan::zona());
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
        abort_unless(auth()->user()?->can('shop.laporan.export') ?? false, 403);
        [$judul, $kolom, $baris] = $this->tabel($laporan);
        $path = tempnam(sys_get_temp_dir(), 'dk-laporan-').'.xlsx';
        app(Spreadsheet::class)->write($path, 'xlsx', [['name' => mb_substr($judul, 0, 31), 'headings' => $kolom, 'rows' => $baris]]);

        return response()->download($path, 'laporan-'.$this->tab.'-'.$this->dari.'-'.$this->sampai.'.xlsx')->deleteFileAfterSend();
    }

    public function render(Laporan $laporan): View
    {
        $kanal = $this->kanal !== '' ? $this->kanal : null;
        $data = match ($this->tab) {
            'penjualan' => ['ringkasan' => $laporan->ringkasan($this->dari, $this->sampai, $kanal), 'harian' => $laporan->harian($this->dari, $this->sampai, $kanal), 'kanalData' => $laporan->perKanal($this->dari, $this->sampai)],
            'stok' => ['stok' => $laporan->stok()],
            default => [],
        };
        [, $kolom, $baris] = $this->tab === 'penjualan' ? [null, [], []] : $this->tabel($laporan);

        return view('shop::livewire.laporan', $data + ['kolom' => $kolom, 'baris' => $baris, 'bisaEkspor' => auth()->user()?->can('shop.laporan.export') ?? false]);
    }

    /**
     * Title, headings and rows of the open tab (shared by the page and the export).
     *
     * @return array{0: string, 1: list<string>, 2: list<list<string|int|null>>}
     */
    private function tabel(Laporan $laporan): array
    {
        $t = fn (string $k) => __('shop::shop.laporan.'.$k);
        $kanal = $this->kanal !== '' ? $this->kanal : null;
        $waktu = fn (?Carbon $d) => $d?->copy()->timezone(Laporan::zona())->format('Y-m-d H:i');

        return match ($this->tab) {
            'produk' => [$t('tab_produk'), [$t('produk'), 'SKU', $t('qty'), $t('omzet')],
                array_map(fn ($r) => [$r['nama'], $r['sku'], $r['qty'], $r['omzet']], $laporan->perProduk($this->dari, $this->sampai, $kanal))],
            'kategori' => [$t('tab_kategori'), [$t('kategori'), $t('qty'), $t('omzet')],
                array_map(fn ($r) => [$r['kategori'], $r['qty'], $r['omzet']], $laporan->perKategori($this->dari, $this->sampai, $kanal))],
            'kupon' => [$t('tab_kupon'), [$t('kupon'), $t('dipakai'), $t('potongan'), $t('omzet')],
                array_map(fn ($r) => [$r['kode'], $r['dipakai'], $r['potongan'], $r['omzet']], $laporan->perKupon($this->dari, $this->sampai))],
            'shift' => [$t('tab_shift'), [$t('kasir'), $t('dibuka'), $t('ditutup'), $t('kas_awal'), $t('transaksi'), $t('penjualan'), $t('kas_seharusnya'), $t('kas_dihitung'), $t('selisih')],
                array_map(fn ($r) => [$r['kasir'], $waktu($r['dibuka']), $waktu($r['ditutup']), $r['kas_awal'], $r['transaksi'], $r['penjualan'], $r['kas_seharusnya'], $r['kas_dihitung'], $r['selisih']], $laporan->perShift($this->dari, $this->sampai))],
            'stok' => [$t('tab_stok'), [$t('produk'), 'SKU', $t('stok'), $t('nilai')],
                array_map(fn ($r) => [$r['nama'], $r['sku'], $r['stok'], $r['nilai']], $laporan->stok()['daftar'])],
            default => [$t('tab_penjualan'), [$t('tanggal'), $t('transaksi'), $t('omzet')],
                array_map(fn ($r) => [$r['tanggal'], $r['transaksi'], $r['omzet']], $laporan->harian($this->dari, $this->sampai, $kanal))],
        };
    }

    /** Valid dates (default: last 30 days), at most a year, start before end; known tab and channel. */
    private function normalkan(): void
    {
        $tz = Laporan::zona();
        $valid = fn (string $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1 && strtotime($d) !== false;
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
        $this->tab = in_array($this->tab, self::TAB, true) ? $this->tab : 'penjualan';
        $this->kanal = in_array($this->kanal, Laporan::KANAL, true) ? $this->kanal : '';
    }
}

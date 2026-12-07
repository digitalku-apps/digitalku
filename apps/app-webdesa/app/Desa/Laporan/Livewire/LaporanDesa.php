<?php

declare(strict_types=1);

namespace App\Desa\Laporan\Livewire;

use App\Desa\Laporan\Laporan;
use App\Desa\Situs\Situs;
use Digitalku\Modules\ImportExport\Files\Spreadsheet;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Village reports page: period filter, one tab per report, XLSX export of the open tab. */
class LaporanDesa extends Component
{
    /** tab => extra permission needed besides desa.laporan.view */
    public const TAB = ['ringkasan' => null, 'surat' => 'desa.surat.view', 'surat_keluar' => 'desa.surat.view', 'pengaduan' => 'desa.pengaduan.view'];

    #[Url]
    public string $tab = '';

    #[Url]
    public string $dari = '';

    #[Url]
    public string $sampai = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('desa.laporan.view') ?? false, 403);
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
        $now = Carbon::now(Situs::zona());
        [$this->dari, $this->sampai] = match ($preset) {
            'bulan' => [$now->copy()->startOfMonth()->toDateString(), $now->toDateString()],
            'bulan_lalu' => [$now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            'tahun' => [$now->copy()->startOfYear()->toDateString(), $now->toDateString()],
            default => [$now->copy()->subDays(29)->toDateString(), $now->toDateString()],
        };
        $this->normalkan();
    }

    public function ekspor(Laporan $laporan): BinaryFileResponse
    {
        abort_unless(auth()->user()?->can('desa.laporan.export') ?? false, 403);
        $this->normalkan();
        [$judul, $kolom, $baris] = $this->tabel($laporan);
        $path = tempnam(sys_get_temp_dir(), 'dk-laporan-').'.xlsx';
        app(Spreadsheet::class)->write($path, 'xlsx', [['name' => mb_substr($judul, 0, 31), 'headings' => $kolom, 'rows' => $baris]]);

        return response()->download($path, 'laporan-desa-'.str_replace('_', '-', $this->tab).'-'.$this->dari.'-'.$this->sampai.'.xlsx')->deleteFileAfterSend();
    }

    public function render(Laporan $laporan): View
    {
        [, $kolom, $baris] = $this->tabel($laporan);
        $data = $this->tab === 'ringkasan'
            ? ['ringkasan' => $laporan->ringkasan($this->dari, $this->sampai), 'harian' => $laporan->harian($this->dari, $this->sampai)]
            : [];

        return view('desa::livewire.laporan', $data + [
            'kolom' => $kolom, 'baris' => $baris, 'tabs' => $this->tabBoleh(),
            'bisaEkspor' => auth()->user()?->can('desa.laporan.export') ?? false,
        ]);
    }

    /** @return list<string> */
    private function tabBoleh(): array
    {
        $u = auth()->user();

        return array_keys(array_filter(self::TAB, fn (?string $izin) => $izin === null || ($u?->can($izin) ?? false), ARRAY_FILTER_USE_BOTH));
    }

    /**
     * Title, headings and rows of the open tab (shared by the page and the export).
     *
     * @return array{0: string, 1: list<string>, 2: list<list<string|int|float|null>>}
     */
    private function tabel(Laporan $laporan): array
    {
        $t = fn (string $k) => __('desa::desa.laporan.'.$k);
        [$d, $s] = [$this->dari, $this->sampai];

        return match ($this->tab) {
            'surat' => [$t('tab_surat'), [$t('jenis'), $t('masuk'), $t('online'), $t('kantor'), $t('selesai'), $t('ditolak'), $t('rata_hari')],
                array_map(fn ($r) => [$r['nama'], $r['masuk'], $r['online'], $r['kantor'], $r['selesai'], $r['ditolak'], $r['rata_hari']], $laporan->perJenis($d, $s))],
            'surat_keluar' => [$t('tab_surat_keluar'), [$t('nomor'), $t('tanggal'), $t('jenis'), $t('pemohon'), $t('sumber'), $t('penandatangan')],
                array_map(fn ($r) => [$r['nomor'], $r['tanggal'], $r['jenis'], $r['pemohon'], $r['sumber'], $r['penandatangan']], $laporan->suratKeluar($d, $s))],
            'pengaduan' => [$t('tab_pengaduan'), [$t('kategori'), $t('masuk'), $t('terbuka'), $t('selesai'), $t('ditolak'), $t('rata_hari_tanggapan')],
                array_map(fn ($r) => [$r['kategori'], $r['masuk'], $r['terbuka'], $r['selesai'], $r['ditolak'], $r['rata_hari']], $laporan->pengaduan($d, $s))],
            default => [$t('tab_ringkasan'), [$t('tanggal'), $t('surat_masuk'), $t('pengaduan_masuk')],
                array_map(fn ($r) => [$r['tanggal'], $r['surat'], $r['pengaduan']], $laporan->harian($d, $s))],
        };
    }

    /** Valid dates (default: last 30 days), at most a year, start before end; a tab the user may open. */
    private function normalkan(): void
    {
        $tz = Situs::zona();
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

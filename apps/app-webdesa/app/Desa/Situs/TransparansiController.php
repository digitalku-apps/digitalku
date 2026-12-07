<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Support\Url;
use App\Desa\Transparansi\Models\Apbdes;
use App\Desa\Transparansi\Models\ApbdesBaris;
use App\Desa\Transparansi\Models\Dokumen;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Public budget transparency (APBDes) and public documents (spec 50 §8, §12). */
class TransparansiController
{
    public function apbdes(Request $request): View
    {
        page_meta()->title(__('desa::desa.situs.menu_transparansi'));
        $tahunan = Apbdes::query()->terbit()->orderByDesc('tahun')->get(['id', 'tahun', 'status', 'nomor_perdes', 'tanggal_penetapan', 'keterangan', 'terbit']);
        $apbdes = $tahunan->firstWhere('tahun', (int) $request->query('tahun')) ?? $tahunan->first();

        return view('theme::pages.transparansi', [
            'apbdes' => $apbdes !== null ? [
                'tahun' => $apbdes->tahun, 'status' => $apbdes->status, 'status_label' => $apbdes->statusLabel(),
                'nomor_perdes' => $apbdes->nomor_perdes,
                'tanggal_penetapan' => $apbdes->tanggal_penetapan !== null ? Situs::tanggal($apbdes->tanggal_penetapan) : null,
                'keterangan' => $apbdes->keterangan,
            ] : null,
            'tahun' => $tahunan->map(fn (Apbdes $a) => ['tahun' => $a->tahun, 'aktif' => $a->id === $apbdes?->id, 'url' => Url::to('transparansi').'?tahun='.$a->tahun])->all(),
            'ringkasan' => $apbdes !== null ? $this->ringkasan($apbdes) : null,
            'grafik' => $apbdes !== null ? $this->grafik($apbdes) : [],
            'rincian' => $apbdes !== null ? $this->rincian($apbdes) : [],
            'dokumen_url' => Url::to('transparansi.dokumen'),
        ]);
    }

    public function dokumen(Request $request): View
    {
        page_meta()->title(__('desa::desa.situs.dokumen_publik'));
        $kategori = in_array($k = (string) $request->query('kategori'), Dokumen::KATEGORI, true) ? $k : null;
        $tahun = (int) $request->query('tahun') ?: null;
        $d = Dokumen::query()->aktif()->when($kategori, fn ($q) => $q->where('kategori', $kategori))->when($tahun, fn ($q) => $q->where('tahun', $tahun))
            ->orderByDesc('tanggal_terbit')->orderByDesc('id')->paginate(20)->withQueryString();
        $ada = Dokumen::query()->aktif()->distinct()->pluck('kategori')->all();
        $base = Url::to('transparansi.dokumen');

        return view('theme::pages.dokumen', [
            'dokumen' => collect($d->items())->map(fn (Dokumen $x) => [
                'judul' => $x->judul, 'kategori' => $x->kategori, 'kategori_label' => $x->kategoriLabel(), 'nomor' => $x->nomor, 'tahun' => $x->tahun,
                'tanggal' => $x->tanggal_terbit !== null ? Situs::tanggal($x->tanggal_terbit) : null, 'deskripsi' => $x->deskripsi,
                'ukuran' => $x->ukuranLabel(), 'unduhan' => $x->unduhan, 'url' => Url::to('transparansi.unduh', ['slug' => $x->slug]),
            ])->all(),
            'kategori' => collect(Dokumen::KATEGORI)->filter(fn ($k) => in_array($k, $ada, true))->map(fn ($k) => [
                'kode' => $k, 'nama' => __('desa::desa.dokumen.kategori_'.$k), 'aktif' => $kategori === $k,
            ])->values()->all(),
            'tahun_opsi' => Dokumen::query()->aktif()->whereNotNull('tahun')->distinct()->orderByDesc('tahun')->pluck('tahun')->map(fn ($t) => (int) $t)->all(),
            'filter' => ['kategori' => $kategori, 'tahun' => $tahun, 'aksi' => $base],
            'semua_url' => $base,
            'halaman' => app(Situs::class)->halaman($d),
            'paginator' => $d,
        ]);
    }

    /** Download a public document; counted once per visitor session. */
    public function unduh(Request $request, string $slug): StreamedResponse
    {
        $d = Dokumen::query()->aktif()->where('slug', $slug)->firstOrFail();
        $disk = Storage::disk(Dokumen::DISK);
        abort_unless($disk->exists($d->berkas), 404);

        $sesi = 'desa_unduh.'.$d->id;
        if (! $request->session()->has($sesi)) {
            $request->session()->put($sesi, true);
            Dokumen::query()->whereKey($d->id)->increment('unduhan');
        }

        return $disk->download($d->berkas, Str::limit($d->slug, 120, '').'.'.(pathinfo($d->berkas, PATHINFO_EXTENSION) ?: 'pdf'));
    }

    /** @return array<string, mixed> */
    private function ringkasan(Apbdes $a): array
    {
        $r = $a->ringkasan();
        $blok = fn (array $x) => $x + ['anggaran_label' => ApbdesBaris::rupiah($x['anggaran']), 'realisasi_label' => ApbdesBaris::rupiah($x['realisasi']),
            'persen' => Apbdes::persen($x['realisasi'], $x['anggaran']), 'persen_label' => Apbdes::persenLabel(Apbdes::persen($x['realisasi'], $x['anggaran']))];

        return [
            'pendapatan' => $blok($r['pendapatan']), 'belanja' => $blok($r['belanja']),
            'penerimaan' => $blok($r['penerimaan']), 'pengeluaran' => $blok($r['pengeluaran']),
            'surplus' => $r['surplus'], 'surplus_label' => ApbdesBaris::rupiah(abs($r['surplus'])),
            'pembiayaan_netto' => $r['pembiayaan_netto'], 'pembiayaan_netto_label' => ApbdesBaris::rupiah(abs($r['pembiayaan_netto'])),
            'silpa' => $r['silpa'], 'silpa_label' => ApbdesBaris::rupiah(abs($r['silpa'])),
        ];
    }

    /**
     * Spending per field (bidang): budget vs realisation, with bar widths relative to the largest budget.
     *
     * @return list<array<string, mixed>>
     */
    private function grafik(Apbdes $a): array
    {
        $rows = ApbdesBaris::query()->where('apbdes_id', $a->id)->where('jenis', ApbdesBaris::BELANJA)->groupBy('kelompok')
            ->selectRaw('kelompok, SUM(anggaran) as a, SUM(realisasi) as r, MIN(urutan) as u, MIN(kode) as k')->orderBy('u')->orderBy('k')->get();
        $maks = (float) ($rows->max(fn ($x) => (float) $x->getAttribute('a')) ?: 1);

        return $rows->map(fn (ApbdesBaris $x) => [
            'label' => $x->kelompok,
            'anggaran' => (float) $x->getAttribute('a'), 'realisasi' => (float) $x->getAttribute('r'),
            'anggaran_label' => ApbdesBaris::rupiah($x->getAttribute('a')), 'realisasi_label' => ApbdesBaris::rupiah($x->getAttribute('r')),
            'persen' => $persen = Apbdes::persen((float) $x->getAttribute('r'), (float) $x->getAttribute('a')),
            'persen_label' => Apbdes::persenLabel($persen),
            'lebar_anggaran' => round((float) $x->getAttribute('a') / $maks * 100, 1),
            'lebar_realisasi' => round(min((float) $x->getAttribute('r'), $maks) / $maks * 100, 1),
        ])->values()->all();
    }

    /**
     * Detail table: kind → group → lines.
     *
     * @return list<array<string, mixed>>
     */
    private function rincian(Apbdes $a): array
    {
        $baris = $a->baris()->get()->groupBy('jenis');
        $out = [];
        foreach (ApbdesBaris::jenisOptions() as $jenis => $label) {
            $items = $baris->get($jenis);
            if ($items === null || $items->isEmpty()) {
                continue;
            }
            $out[] = [
                'jenis' => $jenis, 'label' => $label,
                'anggaran_label' => ApbdesBaris::rupiah($items->sum(fn (ApbdesBaris $b) => (float) $b->anggaran)),
                'realisasi_label' => ApbdesBaris::rupiah($items->sum(fn (ApbdesBaris $b) => (float) $b->realisasi)),
                'kelompok' => $items->groupBy('kelompok')->map(fn ($g, $nama) => [
                    'nama' => (string) $nama,
                    'anggaran_label' => ApbdesBaris::rupiah($g->sum(fn (ApbdesBaris $b) => (float) $b->anggaran)),
                    'realisasi_label' => ApbdesBaris::rupiah($g->sum(fn (ApbdesBaris $b) => (float) $b->realisasi)),
                    'baris' => $g->map(fn (ApbdesBaris $b) => [
                        'kode' => $b->kode, 'uraian' => $b->uraian,
                        'anggaran_label' => ApbdesBaris::rupiah($b->anggaran), 'realisasi_label' => ApbdesBaris::rupiah($b->realisasi),
                        'persen' => $persen = Apbdes::persen((float) $b->realisasi, (float) $b->anggaran),
                        'persen_label' => Apbdes::persenLabel($persen),
                    ])->values()->all(),
                ])->values()->all(),
            ];
        }

        return $out;
    }
}

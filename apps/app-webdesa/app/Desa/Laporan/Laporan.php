<?php

declare(strict_types=1);

namespace App\Desa\Laporan;

use App\Desa\Kabar\Models\Kabar;
use App\Desa\Pengaduan\Models\Pengaduan;
use App\Desa\Situs\Situs;
use App\Desa\Surat\Models\JenisSurat;
use App\Desa\Surat\Models\Surat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Village reports for a period (spec 50 §16 step 10): service numbers, letters per type, the outgoing-letter
 * register and complaints per category. Periods are calendar days in the site's timezone.
 */
class Laporan
{
    /**
     * @return array{surat_masuk: int, surat_selesai: int, surat_ditolak: int, surat_rata_hari: float|null,
     *     pengaduan_masuk: int, pengaduan_selesai: int, pengaduan_rata_hari: float|null, kabar_terbit: int}
     */
    public function ringkasan(string $dari, string $sampai): array
    {
        [$a, $b] = $this->rentang($dari, $sampai);
        $selesai = Surat::query()->where('status', Surat::SELESAI)->whereBetween('selesai_at', [$a, $b])->get(['created_at', 'selesai_at']);
        $ditanggapi = Pengaduan::query()->whereNotNull('ditanggapi_at')->whereBetween('created_at', [$a, $b])->get(['created_at', 'ditanggapi_at']);

        return [
            'surat_masuk' => Surat::query()->whereBetween('created_at', [$a, $b])->count(),
            'surat_selesai' => $selesai->count(),
            'surat_ditolak' => Surat::query()->where('status', Surat::DITOLAK)->whereBetween('updated_at', [$a, $b])->count(),
            'surat_rata_hari' => $this->rataHari($selesai->map(fn (Surat $s) => [$s->created_at, $s->selesai_at])),
            'pengaduan_masuk' => Pengaduan::query()->whereBetween('created_at', [$a, $b])->count(),
            'pengaduan_selesai' => Pengaduan::query()->where('status', Pengaduan::SELESAI)->whereBetween('updated_at', [$a, $b])->count(),
            'pengaduan_rata_hari' => $this->rataHari($ditanggapi->map(fn (Pengaduan $p) => [$p->created_at, $p->ditanggapi_at])),
            'kabar_terbit' => Kabar::query()->tayang()->whereBetween('diterbitkan_at', [$a, $b])->count(),
        ];
    }

    /**
     * New letter requests and complaints per day.
     *
     * @return list<array{tanggal: string, surat: int, pengaduan: int}>
     */
    public function harian(string $dari, string $sampai): array
    {
        [$a, $b] = $this->rentang($dari, $sampai);
        $tz = Situs::zona();
        $hari = fn (Collection $waktu) => $waktu->countBy(fn ($t) => Carbon::parse($t)->timezone($tz)->toDateString());
        $surat = $hari(Surat::query()->whereBetween('created_at', [$a, $b])->pluck('created_at'));
        $aduan = $hari(Pengaduan::query()->whereBetween('created_at', [$a, $b])->pluck('created_at'));

        $out = [];
        for ($d = Carbon::parse($dari, $tz); $d->toDateString() <= $sampai; $d->addDay()) {
            $k = $d->toDateString();
            $out[] = ['tanggal' => $k, 'surat' => (int) ($surat[$k] ?? 0), 'pengaduan' => (int) ($aduan[$k] ?? 0)];
        }

        return $out;
    }

    /**
     * Letters per type: requested in the period, finished, refused, online share, average days to finish.
     *
     * @return list<array{nama: string, masuk: int, online: int, kantor: int, selesai: int, ditolak: int, rata_hari: float|null}>
     */
    public function perJenis(string $dari, string $sampai): array
    {
        [$a, $b] = $this->rentang($dari, $sampai);
        $surat = Surat::query()->whereBetween('created_at', [$a, $b])->get(['jenis_id', 'sumber', 'status', 'created_at', 'selesai_at'])->groupBy('jenis_id');

        return JenisSurat::query()->orderBy('urutan')->orderBy('nama')->get(['id', 'nama'])
            ->map(function (JenisSurat $j) use ($surat) {
                /** @var Collection<int, Surat> $s */
                $s = $surat->get($j->id, collect());
                $selesai = $s->where('status', Surat::SELESAI);

                return [
                    'nama' => $j->nama, 'masuk' => $s->count(), 'online' => $s->where('sumber', 'online')->count(), 'kantor' => $s->where('sumber', 'kantor')->count(),
                    'selesai' => $selesai->count(), 'ditolak' => $s->where('status', Surat::DITOLAK)->count(),
                    'rata_hari' => $this->rataHari($selesai->map(fn (Surat $x) => [$x->created_at, $x->selesai_at])),
                ];
            })
            ->filter(fn (array $r) => $r['masuk'] > 0)->values()->all();
    }

    /**
     * Outgoing-letter register: letters issued (dated) in the period, in number order.
     *
     * @return list<array{nomor: string|null, tanggal: string|null, jenis: string, pemohon: string, sumber: string, penandatangan: string|null}>
     */
    public function suratKeluar(string $dari, string $sampai): array
    {
        return Surat::query()->with('jenis', 'penduduk')->where('status', Surat::SELESAI)
            ->whereBetween('tanggal_surat', [$dari, $sampai])->orderBy('tanggal_surat')->orderBy('id')->get()
            ->map(fn (Surat $s) => [
                'nomor' => $s->nomor, 'tanggal' => $s->tanggal_surat?->toDateString(), 'jenis' => $s->jenis->nama, 'pemohon' => $s->penduduk->nama,
                'sumber' => __('desa::desa.surat.sumber_'.$s->sumber), 'penandatangan' => $s->penandatangan['nama'] ?? null,
            ])->all();
    }

    /**
     * Complaints per category: received in the period and where they stand now.
     *
     * @return list<array{kategori: string, masuk: int, terbuka: int, selesai: int, ditolak: int, rata_hari: float|null}>
     */
    public function pengaduan(string $dari, string $sampai): array
    {
        [$a, $b] = $this->rentang($dari, $sampai);
        $semua = Pengaduan::query()->whereBetween('created_at', [$a, $b])->get(['kategori', 'status', 'created_at', 'ditanggapi_at'])->groupBy('kategori');

        return collect(Pengaduan::KATEGORI)->map(function (string $k) use ($semua) {
            /** @var Collection<int, Pengaduan> $p */
            $p = $semua->get($k, collect());

            return [
                'kategori' => __('desa::desa.pengaduan.kategori_'.$k), 'masuk' => $p->count(),
                'terbuka' => $p->whereIn('status', [Pengaduan::BARU, Pengaduan::DIPROSES])->count(),
                'selesai' => $p->where('status', Pengaduan::SELESAI)->count(), 'ditolak' => $p->where('status', Pengaduan::DITOLAK)->count(),
                'rata_hari' => $this->rataHari($p->whereNotNull('ditanggapi_at')->map(fn (Pengaduan $x) => [$x->created_at, $x->ditanggapi_at])),
            ];
        })->filter(fn (array $r) => $r['masuk'] > 0)->values()->all();
    }

    /** @return array{0: Carbon, 1: Carbon} start and end of the period as UTC instants */
    private function rentang(string $dari, string $sampai): array
    {
        $tz = Situs::zona();

        return [Carbon::parse($dari, $tz)->startOfDay()->utc(), Carbon::parse($sampai, $tz)->endOfDay()->utc()];
    }

    /** @param  iterable<array{0: Carbon|null, 1: Carbon|null}>  $pasangan  (start, end) pairs → average days, one decimal */
    private function rataHari(iterable $pasangan): ?float
    {
        $hari = collect($pasangan)->filter(fn (array $p) => $p[0] !== null && $p[1] !== null)->map(fn (array $p) => $p[0]->diffInSeconds($p[1]) / 86400);

        return $hari->isEmpty() ? null : round((float) $hari->avg(), 1);
    }
}

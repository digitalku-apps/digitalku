<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Galeri\Models\Album;
use App\Desa\Galeri\Models\Video;
use App\Desa\Potensi\Models\KategoriPotensi;
use App\Desa\Potensi\Models\Potensi;
use App\Desa\Potensi\Models\Produk;
use App\Desa\Potensi\Models\Umkm;
use App\Desa\Support\Galeri;
use App\Desa\Support\Url;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Public potential, local business catalogue and gallery pages (spec 50 §6–7, §12). */
class PotensiController
{
    public function potensi(Request $request): View
    {
        page_meta()->title(__('desa::desa.situs.menu_potensi'));
        $kategori = KategoriPotensi::query()->whereHas('potensi', fn ($q) => $q->aktif())->orderBy('urutan')->orderBy('nama')->get();
        $pilih = $kategori->firstWhere('slug', (string) $request->query('kategori'));
        $p = Potensi::query()->aktif()->with('kategori')->when($pilih, fn ($q) => $q->where('kategori_id', $pilih?->id))
            ->orderBy('urutan')->orderByDesc('id')->paginate(12)->withQueryString();

        return view('theme::pages.potensi-list', [
            'potensi' => collect($p->items())->map(fn (Potensi $x) => self::potensiKartu($x))->all(),
            'kategori' => $kategori->map(fn (KategoriPotensi $k) => [
                'nama' => $k->nama, 'ikon' => $k->ikon, 'aktif' => $pilih?->id === $k->id, 'url' => Url::to('potensi').'?kategori='.$k->slug,
            ])->all(),
            'semua_url' => Url::to('potensi'),
            'halaman' => app(Situs::class)->halaman($p),
            'paginator' => $p,
        ]);
    }

    public function potensiShow(string $slug): View
    {
        $p = Potensi::query()->aktif()->with('kategori')->where('slug', $slug)->firstOrFail();
        page_meta()->title($p->judul)->description($p->ringkasan ? Str::limit($p->ringkasan, 160) : null)->image($p->gambarUrl());

        return view('theme::pages.potensi', [
            'potensi' => self::potensiKartu($p) + [
                'isi' => ProfilController::html($p->isi),
                'galeri' => Galeri::tampil($p->galeri, Potensi::DISK),
                'lokasi' => $p->lokasi,
                'peta_url' => $p->peta_url,
            ],
        ]);
    }

    public function umkm(Request $request): View
    {
        page_meta()->title(__('desa::desa.situs.menu_umkm'));
        $kategori = in_array($k = (string) $request->query('kategori'), Umkm::KATEGORI, true) ? $k : null;
        $u = Umkm::query()->aktif()->withCount('produk')->when($kategori, fn ($q) => $q->where('kategori', $kategori))
            ->orderBy('nama')->paginate(12)->withQueryString();
        $ada = Umkm::query()->aktif()->distinct()->pluck('kategori')->all();

        return view('theme::pages.umkm-list', [
            'umkm' => collect($u->items())->map(fn (Umkm $x) => $this->umkmKartu($x))->all(),
            'kategori' => collect(Umkm::KATEGORI)->filter(fn ($k) => in_array($k, $ada, true))->map(fn ($k) => [
                'nama' => __('desa::desa.umkm.kategori_'.$k), 'aktif' => $kategori === $k, 'url' => Url::to('umkm').'?kategori='.$k,
            ])->values()->all(),
            'semua_url' => Url::to('umkm'),
            'halaman' => app(Situs::class)->halaman($u),
            'paginator' => $u,
        ]);
    }

    public function umkmShow(string $slug): View
    {
        $u = Umkm::query()->aktif()->with('produk')->where('slug', $slug)->firstOrFail();
        page_meta()->title($u->nama)->description($u->deskripsi ? Str::limit($u->deskripsi, 160) : null)->image($u->fotoUrl());

        return view('theme::pages.umkm', [
            'umkm' => $this->umkmKartu($u) + [
                'alamat' => $u->alamat,
                'whatsapp' => $u->waUrl(__('desa::desa.situs.wa_halo', ['nama' => $u->nama])),
                'produk' => $u->produk->map(fn (Produk $p) => [
                    'nama' => $p->nama, 'harga' => $p->hargaLabel(), 'deskripsi' => $p->deskripsi, 'foto' => $p->fotoUrl(),
                    'whatsapp' => $u->waUrl(__('desa::desa.situs.wa_pesan', ['produk' => $p->nama, 'nama' => $u->nama])),
                ])->all(),
            ],
        ]);
    }

    public function galeri(): View
    {
        page_meta()->title(__('desa::desa.situs.menu_galeri'));

        return view('theme::pages.galeri', [
            'album' => Album::query()->aktif()->orderByDesc('tanggal')->orderByDesc('id')->limit(48)->get()->map(fn (Album $a) => [
                'judul' => $a->judul, 'url' => Url::to('galeri.album', ['slug' => $a->slug]), 'sampul' => $a->sampul(),
                'jumlah' => count($a->foto ?? []), 'tanggal' => $a->tanggal !== null ? Situs::tanggal($a->tanggal) : null,
            ])->all(),
            'video' => Video::query()->aktif()->orderByDesc('tanggal')->orderByDesc('id')->limit(24)->get()
                ->map(fn (Video $v) => ['judul' => $v->judul, 'embed' => Galeri::embed($v->url), 'gambar' => Galeri::thumbnail($v->url), 'url' => $v->url])
                ->filter(fn ($v) => $v['embed'] !== null)->values()->all(),
        ]);
    }

    public function album(string $slug): View
    {
        $a = Album::query()->aktif()->where('slug', $slug)->firstOrFail();
        page_meta()->title($a->judul)->description($a->deskripsi ? Str::limit($a->deskripsi, 160) : null)->image($a->sampul());

        return view('theme::pages.album', [
            'album' => [
                'judul' => $a->judul, 'deskripsi' => $a->deskripsi, 'tanggal' => $a->tanggal !== null ? Situs::tanggal($a->tanggal) : null,
                'foto' => Galeri::tampil($a->foto, Album::DISK),
            ],
            'kembali' => Url::to('galeri'),
        ]);
    }

    /** @return array{judul: string, url: string, ringkasan: string|null, gambar: string|null, kategori: array{nama: string, ikon: string|null}|null} */
    public static function potensiKartu(Potensi $p): array
    {
        return [
            'judul' => $p->judul, 'url' => Url::to('potensi.show', ['slug' => $p->slug]), 'ringkasan' => $p->ringkasan, 'gambar' => $p->gambarUrl(),
            'kategori' => $p->kategori !== null ? ['nama' => $p->kategori->nama, 'ikon' => $p->kategori->ikon] : null,
        ];
    }

    /** @return array{nama: string, url: string, pemilik: string|null, kategori: string, deskripsi: string|null, foto: string|null, jumlah_produk: int} */
    private function umkmKartu(Umkm $u): array
    {
        return [
            'nama' => $u->nama, 'url' => Url::to('umkm.show', ['slug' => $u->slug]), 'pemilik' => $u->pemilik,
            'kategori' => __('desa::desa.umkm.kategori_'.$u->kategori), 'deskripsi' => $u->deskripsi, 'foto' => $u->fotoUrl(),
            'jumlah_produk' => (int) ($u->getAttribute('produk_count') ?? $u->produk->count()),
        ];
    }
}

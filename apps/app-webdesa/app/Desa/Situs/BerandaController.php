<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Galeri\Models\Album;
use App\Desa\Kabar\Models\Agenda;
use App\Desa\Kabar\Models\Pengumuman;
use App\Desa\Potensi\Models\Potensi;
use App\Desa\Profil\Models\Profil;
use App\Desa\Statistik\Statistik;
use App\Desa\Support\Galeri;
use App\Desa\Support\Url;
use Illuminate\Contracts\View\View;

/** Public home page; themes receive ready-made data (spec 50 §12). */
class BerandaController
{
    public function index(Situs $situs, Statistik $statistik): View
    {
        $profil = Profil::data();
        $ringkasan = $statistik->ringkasan();

        return view('theme::pages.home', [
            'sambutan' => ProfilController::html($profil->sambutan),
            'foto_kantor' => $profil->fotoKantorUrl(),
            'kabar' => $situs->kabarList($situs->kabarTayang()->latest('diterbitkan_at')->limit(6)->get()),
            'pengumuman' => Pengumuman::query()->tayang()->orderByDesc('disematkan')->orderByDesc('mulai')->limit(4)->get()
                ->map(fn (Pengumuman $p) => $situs->pengumumanData($p))->all(),
            'agenda' => Agenda::query()->mendatang()->orderBy('mulai')->limit(4)->get()->map(fn (Agenda $a) => $situs->agendaData($a))->all(),
            'statistik' => $ringkasan['penduduk'] > 0 ? $ringkasan + ['url' => Url::to('statistik')] : null,
            'potensi' => Potensi::query()->aktif()->with('kategori')->orderBy('urutan')->latest('id')->limit(3)->get()
                ->map(fn (Potensi $p) => PotensiController::potensiKartu($p))->all(),
            'galeri' => Album::query()->aktif()->orderByDesc('tanggal')->orderByDesc('id')->limit(4)->get()
                ->flatMap(fn (Album $a) => collect(Galeri::tampil($a->foto, Album::DISK))->take(4)->map(fn (array $f) => $f + ['album' => $a->judul, 'album_url' => Url::to('galeri.album', ['slug' => $a->slug])]))
                ->take(8)->values()->all(),
            'layanan' => self::layananCepat(),
        ]);
    }

    /**
     * Quick links to the public services, in the order themes show them.
     *
     * @return list<array{kunci: string, label: string, url: string, ikon: string}>
     */
    public static function layananCepat(): array
    {
        $t = fn (string $k) => __('desa::desa.situs.'.$k);

        return array_values(array_filter([
            LayananController::online() ? ['kunci' => 'surat', 'label' => $t('ajukan_surat'), 'url' => Url::to('layanan'), 'ikon' => 'file-text'] : null,
            ['kunci' => 'status', 'label' => $t('cek_status'), 'url' => Url::to('layanan.status'), 'ikon' => 'search'],
            PengaduanController::aktif() ? ['kunci' => 'pengaduan', 'label' => $t('buat_pengaduan'), 'url' => Url::to('pengaduan.buat'), 'ikon' => 'message-square-warning'] : null,
            ['kunci' => 'transparansi', 'label' => $t('menu_transparansi'), 'url' => Url::to('transparansi'), 'ikon' => 'wallet'],
            ['kunci' => 'statistik', 'label' => $t('menu_statistik'), 'url' => Url::to('statistik'), 'ikon' => 'chart-column'],
            ['kunci' => 'kontak', 'label' => $t('menu_kontak'), 'url' => Url::to('kontak'), 'ikon' => 'phone'],
        ]));
    }
}

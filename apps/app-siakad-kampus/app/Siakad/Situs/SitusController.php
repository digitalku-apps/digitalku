<?php

declare(strict_types=1);

namespace App\Siakad\Situs;

use App\Siakad\Pengumuman\Models\Pengumuman;
use App\Siakad\Situs\Models\Halaman;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Public website pages, rendered by the active theme (fallback: resources/views/frontend). */
final class SitusController
{
    public function beranda(): View
    {
        return view('theme::pages.home', [
            'pengumuman' => Publik::terbaru(3),
            'prodi' => Publik::prodi(),
            'statistik' => Publik::statistik(),
            'tautan' => Publik::tautan(),
        ]);
    }

    public function pengumuman(): View
    {
        $page = Publik::pengumuman()->paginate(10)->withQueryString();

        return view('theme::pages.news', [
            'title' => __('siakad::siakad.situs.announcements'),
            'items' => collect($page->items())->map(fn (Pengumuman $p) => Publik::item($p))->values()->all(),
            'halaman' => ['ke' => $page->currentPage(), 'dari' => $page->lastPage(), 'sebelum' => $page->previousPageUrl(), 'berikut' => $page->nextPageUrl()],
            'tautan' => Publik::tautan(),
        ]);
    }

    public function baca(Request $request): View
    {
        $p = Publik::pengumuman()->findOrFail((int) $request->route('pengumuman'));
        $item = Publik::item($p);

        return view('theme::pages.news-detail', [
            'title' => $item['judul'],
            'item' => $item,
            'lainnya' => Publik::terbaru(3, $p->id),
            'tautan' => Publik::tautan(),
        ]);
    }

    public function halaman(Request $request): View
    {
        $h = Publik::halamanQuery()->where('slug', (string) $request->route('halaman'))->first();
        abort_unless($h instanceof Halaman, 404);
        $halaman = Publik::halaman($h);

        return view('theme::pages.page', [
            'title' => $halaman['judul'],
            'halaman' => $halaman,
            'tautan' => Publik::tautan(),
        ]);
    }

    public function kontak(): View
    {
        return view('theme::pages.contact', [
            'title' => __('siakad::siakad.situs.contact'),
            'kontak' => Publik::kontak(),
            'tautan' => Publik::tautan(),
        ]);
    }
}

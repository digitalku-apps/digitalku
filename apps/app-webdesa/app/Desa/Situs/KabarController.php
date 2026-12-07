<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Kabar\Akses;
use App\Desa\Kabar\Models\Agenda;
use App\Desa\Kabar\Models\Kabar;
use App\Desa\Kabar\Models\Kategori;
use App\Desa\Kabar\Models\Pengumuman;
use App\Desa\Kabar\Models\SlugLama;
use App\Desa\Support\Url;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Public news, announcements, events and the RSS feed (spec 50 §5, §12). */
class KabarController
{
    public function __construct(private readonly Situs $situs) {}

    public function index(): View
    {
        page_meta()->title(__('desa::desa.situs.menu_kabar'));

        return $this->daftar(__('desa::desa.situs.menu_kabar'), $this->situs->kabarTayang());
    }

    public function kategori(string $slug): View
    {
        $k = Kategori::query()->where('slug', $slug)->firstOrFail();
        page_meta()->title($k->nama);

        return $this->daftar($k->nama, $this->situs->kabarTayang()->where('kategori_id', $k->id));
    }

    public function show(string $slug): View|RedirectResponse
    {
        $kabar = Kabar::query()->with(['kategori', 'penulis'])->where('slug', $slug)->first();
        if ($kabar === null) {
            $lama = SlugLama::query()->where('slug', $slug)->first();
            $baru = $lama !== null ? Kabar::query()->find($lama->kabar_id) : null;
            abort_if($baru === null, 404);

            return redirect(Situs::kabarUrl($baru), 301);
        }
        // Drafts and scheduled items: only for staff who may edit them (preview).
        $user = auth()->user();
        $pratinjau = ! Kabar::query()->tayang()->whereKey($kabar->id)->exists();
        abort_if($pratinjau && ! ($user instanceof User && Akses::bolehUbah($user, $kabar)), 404);

        $url = Situs::kabarUrl($kabar);
        page_meta()->title($kabar->judul)->description($kabar->ringkasan ? Str::limit($kabar->ringkasan, 160) : null)
            ->image($kabar->gambarUrl())->type('article')->canonical($url)->dates($kabar->diterbitkan_at, $kabar->updated_at)->noindex($pratinjau)
            ->with('schema', Seo::kabar($kabar, $url));

        return view('theme::pages.kabar', [
            'kabar' => $this->situs->kabarKartu($kabar) + [
                'isi' => ProfilController::html($kabar->isi),
                'gambar_keterangan' => $kabar->gambar_keterangan,
            ],
            'terkait' => $this->situs->kabarList($this->situs->kabarTayang()->whereKeyNot($kabar->id)
                ->when($kabar->kategori_id, fn (Builder $q) => $q->where('kategori_id', $kabar->kategori_id))->latest('diterbitkan_at')->limit(3)->get()),
            'pratinjau' => $pratinjau,
        ]);
    }

    public function pengumuman(): View
    {
        page_meta()->title(__('desa::desa.situs.menu_pengumuman'));
        $p = Pengumuman::query()->tayang()->orderByDesc('disematkan')->orderByDesc('mulai')->orderByDesc('id')->paginate(10);

        return view('theme::pages.pengumuman', [
            'pengumuman' => collect($p->items())->map(fn (Pengumuman $x) => $this->situs->pengumumanData($x))->all(),
            'halaman' => $this->situs->halaman($p),
            'paginator' => $p,
        ]);
    }

    public function agenda(): View
    {
        page_meta()->title(__('desa::desa.situs.menu_agenda'));

        return view('theme::pages.agenda', [
            'mendatang' => Agenda::query()->mendatang()->orderBy('mulai')->limit(30)->get()->map(fn (Agenda $a) => $this->situs->agendaData($a))->all(),
            'lewat' => Agenda::query()->lewat()->orderByDesc('mulai')->limit(20)->get()->map(fn (Agenda $a) => $this->situs->agendaData($a))->all(),
        ]);
    }

    public function rss(): Response
    {
        $nama = (string) setting('general.identity.name', config('app.name'));
        $xml = view('desa::feed.rss', [
            'judul' => $nama,
            'tautan' => Url::to('home'),
            'self' => Url::to('rss'),
            'deskripsi' => Situs::wilayahAdministratif() ?? $nama,
            'kabar' => $this->situs->kabarTayang()->latest('diterbitkan_at')->limit(30)->get(),
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    /** @param  Builder<Kabar>  $query */
    private function daftar(string $judul, Builder $query): View
    {
        $p = $query->latest('diterbitkan_at')->latest('id')->paginate((int) setting('desa.kabar.per_halaman', 9))->withQueryString();

        return view('theme::pages.kabar-list', [
            'judul' => $judul,
            'kabar' => $this->situs->kabarList($p->items()),
            'kategori' => Kategori::query()->whereHas('kabar', fn ($q) => $q->tayang())->orderBy('urutan')->orderBy('nama')->get()
                ->map(fn (Kategori $k) => ['nama' => $k->nama, 'url' => Url::to('kabar.kategori', ['slug' => $k->slug])])->all(),
            'halaman' => $this->situs->halaman($p),
            'paginator' => $p,
        ]);
    }
}

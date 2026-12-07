<?php

declare(strict_types=1);

namespace App\News\Situs;

use App\News\Artikel\Models\Article;
use App\News\Penulis\Models\Author;
use App\News\Support\Url;
use App\News\Taksonomi\Models\Category;
use App\News\Taksonomi\Models\Tag;
use App\News\Taksonomi\Models\Topic;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Article lists (spec 40 §11): section, tag, topic, author, search and the
 * date index. All render theme::pages.list with the same card data.
 */
class ArsipController
{
    public function __construct(private readonly Portal $portal) {}

    public function rubrik(string $rubrik): View
    {
        $c = Category::query()->aktif()->where('slug', $rubrik)->firstOrFail();
        $ids = Portal::rubrikDanAnak($c);
        $q = $this->portal->tayang()->where(fn (Builder $w) => $w->whereIn('category_id', $ids)
            ->orWhereHas('categories', fn (Builder $k) => $k->whereIn('news_categories.id', $ids)))
            ->orderByDesc('disematkan');
        page_meta()->title($c->nama)->description($c->deskripsi ? Str::limit($c->deskripsi, 160) : null);

        return $this->daftar('rubrik', $c->nama, $q, [
            'deskripsi' => $c->deskripsi,
            'rubrik' => $this->portal->rubrikData($c) + [
                'induk' => $c->parent !== null ? $this->portal->rubrikData($c->parent) : null,
                'anak' => $c->children()->aktif()->orderBy('urutan')->get()->map(fn (Category $a) => $this->portal->rubrikData($a))->all(),
            ],
            'rss' => Url::to('rss.rubrik', ['rubrik' => $c->slug]),
        ]);
    }

    public function tag(string $slug): View
    {
        $t = Tag::query()->where('slug', $slug)->firstOrFail();
        page_meta()->title('#'.$t->nama);

        return $this->daftar('tag', '#'.$t->nama, $this->portal->tayang()->whereHas('tags', fn (Builder $k) => $k->where('news_tags.id', $t->id)));
    }

    public function topik(string $slug): View
    {
        $t = Topic::query()->aktif()->where('slug', $slug)->firstOrFail();
        page_meta()->title($t->judul)->description($t->deskripsi ? Str::limit($t->deskripsi, 160) : null)->image($t->gambarUrl());

        return $this->daftar('topik', $t->judul, $this->portal->tayang()->whereHas('topics', fn (Builder $k) => $k->where('news_topics.id', $t->id)), [
            'deskripsi' => $t->deskripsi,
            'topik' => $this->portal->topikData($t),
        ]);
    }

    public function penulis(string $slug): View
    {
        $p = Author::query()->where('slug', $slug)->firstOrFail();
        page_meta()->title($p->nama)->description($p->bio ? Str::limit($p->bio, 160) : null)->image($p->fotoUrl())->type('profile');

        return $this->daftar('penulis', $p->nama, $this->portal->tayang()->where('author_id', $p->user_id)->where(fn (Builder $w) => $w->whereNull('byline_tamu')->orWhere('byline_tamu', '')), [
            'penulis' => $this->portal->penulisData($p),
        ]);
    }

    public function cari(Request $request): View
    {
        $kata = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $q = $this->portal->tayang();
        if (mb_strlen($kata) >= 2) {
            $like = '%'.mb_strtolower(addcslashes($kata, '%_\\')).'%';
            $q->where(fn (Builder $w) => $w->whereRaw('LOWER(judul) LIKE ?', [$like])->orWhereRaw('LOWER(ringkasan) LIKE ?', [$like]));
        } else {
            $q->whereRaw('1 = 0');
        }
        page_meta()->title(__('news::news.situs.cari'))->noindex();

        return $this->daftar('cari', $kata !== '' ? __('news::news.situs.hasil_cari', ['q' => $kata]) : __('news::news.situs.cari'), $q, ['q' => $kata]);
    }

    public function indeks(Request $request): View
    {
        $zona = Portal::zona();
        try {
            $tanggal = Carbon::createFromFormat('Y-m-d', (string) $request->query('tanggal', ''), $zona)?->startOfDay();
        } catch (\Throwable) {
            $tanggal = null;
        }
        $tanggal ??= now($zona)->startOfDay();
        if ($tanggal->isFuture()) {
            $tanggal = now($zona)->startOfDay();
        }
        $rubrik = $request->filled('rubrik') ? Category::query()->aktif()->where('slug', (string) $request->query('rubrik'))->first() : null;
        $q = $this->portal->tayang()->whereBetween('diterbitkan_at', [$tanggal->copy()->timezone(config('app.timezone')), $tanggal->copy()->endOfDay()->timezone(config('app.timezone'))])
            ->when($rubrik !== null, fn (Builder $b) => $b->whereIn('category_id', Portal::rubrikDanAnak($rubrik)));
        page_meta()->title(__('news::news.situs.indeks'));
        $hari = fn (Carbon $d) => Url::to('indeks', array_filter(['tanggal' => $d->format('Y-m-d'), 'rubrik' => $rubrik?->slug]));

        return $this->daftar('indeks', __('news::news.situs.indeks_tanggal', ['tanggal' => $tanggal->translatedFormat('l, j F Y')]), $q, [
            'indeks' => [
                'tanggal' => $tanggal->format('Y-m-d'),
                'maks' => Carbon::now(Portal::zona())->format('Y-m-d'),
                'rubrik' => $rubrik?->slug,
                'sebelum' => $hari($tanggal->copy()->subDay()),
                'berikut' => $tanggal->isToday() ? null : $hari($tanggal->copy()->addDay()),
                'aksi' => Url::to('indeks'),
                'opsi_rubrik' => Category::query()->aktif()->orderBy('nama')->get()->map(fn (Category $c) => ['slug' => $c->slug, 'nama' => $c->path()])->all(),
            ],
        ], 30);
    }

    /**
     * @param  Builder<Article>  $query
     * @param  array<string, mixed>  $extra
     */
    private function daftar(string $jenis, string $judul, Builder $query, array $extra = [], ?int $per = null): View
    {
        $p = $query->latest('diterbitkan_at')->latest('id')->paginate($per ?? $this->portal->perHalaman())->withQueryString();

        return view('theme::pages.list', $extra + [
            'jenis' => $jenis,
            'judul' => $judul,
            'artikel' => $this->portal->kartuList($p->items()),
            'halaman' => $this->portal->halaman($p),
            'paginator' => $p,
            'populer' => $this->portal->kartuList($this->portal->populer()),
        ]);
    }
}

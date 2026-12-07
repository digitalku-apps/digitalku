<?php

declare(strict_types=1);

namespace App\News\Situs;

use App\Models\User;
use App\News\Artikel\Models\Article;
use App\News\Artikel\Models\OldSlug;
use App\News\Artikel\Redaksi;
use App\News\Iklan\Penayang;
use App\News\Komentar\Models\Comment;
use App\News\Komentar\Moderasi;
use App\News\Penulis\Models\Author;
use App\News\Support\Media;
use App\News\Taksonomi\Models\Tag;
use App\News\Taksonomi\Models\Topic;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/** Article page (spec 40 §4, §11). Old slugs and wrong paths redirect (301) to the canonical URL. */
class ArtikelController
{
    public function __construct(private readonly Portal $portal) {}

    public function show(Request $request): View|RedirectResponse
    {
        $slug = (string) $request->route('slug');
        $a = Article::query()->with(['category.parent', 'author.newsAuthor', 'tags', 'topics'])->where('slug', $slug)->first();
        if ($a === null) {
            $lama = OldSlug::query()->where('slug', $slug)->first();
            $a = $lama !== null ? Article::query()->find($lama->article_id) : null;
            abort_if($a === null || ! $a->tayang(), 404);

            return redirect()->to(Portal::artikelUrl($a), 301);
        }

        $pratinjau = ! $a->tayang();
        if ($pratinjau) {
            $u = auth()->user();
            abort_unless($u instanceof User && app(Redaksi::class)->bolehLihat($u, $a), 404);
        }

        $url = Portal::artikelUrl($a);
        if (! $pratinjau && rtrim(parse_url($url, PHP_URL_PATH) ?: '/', '/') !== rtrim('/'.ltrim($request->path(), '/'), '/')) {
            return redirect()->to($url, 301);
        }

        $kartu = $this->portal->kartu($a);
        $profil = $a->byline_tamu ? null : $a->author?->newsAuthor;
        $terkait = $this->portal->tayang()->whereKeyNot($a->id)->where('category_id', $a->category_id)->latest('diterbitkan_at')->limit(4)->get();

        page_meta()->title($a->judul_seo ?: $a->judul)->description($a->ringkasan ? Str::limit($a->ringkasan, 160) : null)
            ->image($a->gambarUrl())->type('article')->canonical($url)->dates($a->diterbitkan_at, $a->updated_at)
            ->noindex($a->noindex || $pratinjau)->with('schema', Seo::artikel($a, $url))
            ->with('news.baca', $pratinjau ? null : route('news.baca', $a->id, false));

        return view('theme::pages.article', [
            'artikel' => $kartu + [
                'isi' => new HtmlString(app(Penayang::class)->sisipkan((string) Portal::denganDateline($a->isi, $a->dateline), (int) setting('berita.iklan.paragraf', 3))),
                'gambar_kredit' => $a->gambar_kredit,
                'galeri' => $a->tipe === Article::FOTO ? collect($a->galeri ?? [])
                    ->map(fn (array $g) => ['url' => (string) Media::url($g['url'], Article::DISK), 'keterangan' => $g['keterangan'] ?? null])->values()->all() : [],
                'video' => $a->tipe === Article::VIDEO ? Portal::embed($a->video_url) : null,
                'dateline' => $a->dateline,
                'sumber' => $a->sumber !== null ? ['nama' => $a->sumber, 'url' => $a->sumber_url] : null,
                'diperbarui_label' => $a->updated_at !== null && $a->diterbitkan_at !== null && $a->updated_at->gt($a->diterbitkan_at->copy()->addMinutes(10))
                    ? Portal::waktu($a->updated_at) : null,
                'tag' => $a->tags->map(fn (Tag $t) => $this->portal->tagData($t))->all(),
                'topik' => $a->topics->where('aktif', true)->map(fn (Topic $t) => $this->portal->topikData($t))->values()->all(),
                'profil' => $profil instanceof Author ? $this->portal->penulisData($profil) : null,
            ],
            'terkait' => $this->portal->kartuList($terkait),
            'populer' => $this->portal->kartuList($this->portal->populer()),
            'komentar' => $this->komentar($a),
            'bagikan' => Portal::bagikan($url, $a->judul),
            'pratinjau' => $pratinjau,
        ]);
    }

    /**
     * Live comments with their replies, for the theme (spec 40 §7). Text is plain: escaped, line breaks kept, links inert.
     *
     * @return array{tampil: bool, terbuka: bool, url: string, jumlah: int, daftar: list<array<string, mixed>>}
     */
    private function komentar(Article $a): array
    {
        $moderasi = app(Moderasi::class);
        $tampil = $moderasi->tampil($a);
        $semua = $tampil ? Comment::query()->terbit()->where('article_id', $a->id)->oldest()->get() : collect();
        $data = fn (Comment $c) => [
            'id' => $c->id, 'nama' => $c->nama, 'redaksi' => $c->user_id !== null,
            'isi' => new HtmlString(nl2br(e($c->isi))),
            'waktu' => $c->created_at?->toIso8601String(), 'waktu_label' => Portal::waktu($c->created_at),
        ];

        return [
            'tampil' => $tampil,
            'terbuka' => $tampil && $moderasi->terbuka($a),
            'url' => route('komentar.kirim', $a->id),
            'jumlah' => $semua->count(),
            'daftar' => $semua->whereNull('parent_id')->map(fn (Comment $c) => $data($c) + [
                'balasan' => $semua->where('parent_id', $c->id)->map($data)->values()->all(),
            ])->values()->all(),
        ];
    }
}

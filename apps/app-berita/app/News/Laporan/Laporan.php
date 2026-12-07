<?php

declare(strict_types=1);

namespace App\News\Laporan;

use App\Models\User;
use App\News\Artikel\Models\Article;
use App\News\Iklan\Models\Ad;
use App\News\Komentar\Models\Comment;
use App\News\Situs\Portal;
use App\News\Taksonomi\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Newsroom reports for a period of whole days in the site time zone (spec 40 §1):
 * output per author / section, most read, ads (impressions, clicks, CTR).
 * "Published" = live articles whose publish time falls in the period; reads and
 * ad figures come from the daily aggregates of the period.
 */
class Laporan
{
    /**
     * Start and end (inclusive days, site time zone) as UTC instants.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function batas(string $dari, string $sampai): array
    {
        $tz = Portal::zona();

        return [Carbon::parse($dari, $tz)->startOfDay()->utc(), Carbon::parse($sampai, $tz)->endOfDay()->utc()];
    }

    /** @return array{terbit: int, pembaca: int, komentar: int, tayang_iklan: int, klik_iklan: int} */
    public function ringkasan(string $dari, string $sampai): array
    {
        [$a, $b] = self::batas($dari, $sampai);
        $iklan = DB::table('news_ad_stats')->whereBetween('tanggal', [$dari, $sampai])->selectRaw('COALESCE(SUM(tayang), 0) as tayang, COALESCE(SUM(klik), 0) as klik')->first();

        return [
            'terbit' => $this->terbit($a, $b)->count(),
            'pembaca' => (int) DB::table('news_article_views')->whereBetween('tanggal', [$dari, $sampai])->sum('jumlah'),
            'komentar' => Comment::query()->where('status', Comment::TERBIT)->whereBetween('created_at', [$a, $b])->count(),
            'tayang_iklan' => (int) ($iklan->tayang ?? 0),
            'klik_iklan' => (int) ($iklan->klik ?? 0),
        ];
    }

    /** @return list<array{tanggal: string, terbit: int, pembaca: int}> */
    public function harian(string $dari, string $sampai): array
    {
        [$a, $b] = self::batas($dari, $sampai);
        $tz = Portal::zona();
        $terbit = [];
        foreach ($this->terbit($a, $b)->pluck('diterbitkan_at') as $t) {
            $hari = Carbon::parse($t)->timezone($tz)->toDateString();
            $terbit[$hari] = ($terbit[$hari] ?? 0) + 1;
        }
        $pembaca = DB::table('news_article_views')->whereBetween('tanggal', [$dari, $sampai])
            ->groupBy('tanggal')->selectRaw('tanggal, SUM(jumlah) as jumlah')->pluck('jumlah', 'tanggal')
            ->mapWithKeys(fn ($v, $k) => [substr((string) $k, 0, 10) => (int) $v])->all();

        $hasil = [];
        for ($d = Carbon::parse($dari); $d->lte(Carbon::parse($sampai)); $d->addDay()) {
            $k = $d->toDateString();
            $hasil[] = ['tanggal' => $k, 'terbit' => $terbit[$k] ?? 0, 'pembaca' => $pembaca[$k] ?? 0];
        }

        return $hasil;
    }

    /** @return list<array{nama: string, terbit: int, pembaca: int, komentar: int}> */
    public function perPenulis(string $dari, string $sampai): array
    {
        [$a, $b] = self::batas($dari, $sampai);
        $terbit = $this->terbit($a, $b)->whereNotNull('author_id')->groupBy('author_id')->selectRaw('author_id, COUNT(*) as n')->pluck('n', 'author_id');
        $pembaca = DB::table('news_article_views')->join('news_articles', 'news_articles.id', '=', 'news_article_views.article_id')
            ->whereBetween('news_article_views.tanggal', [$dari, $sampai])->whereNotNull('news_articles.author_id')
            ->groupBy('news_articles.author_id')->selectRaw('news_articles.author_id as id, SUM(news_article_views.jumlah) as n')->pluck('n', 'id');
        $komentar = DB::table('news_comments')->join('news_articles', 'news_articles.id', '=', 'news_comments.article_id')
            ->where('news_comments.status', Comment::TERBIT)->whereBetween('news_comments.created_at', [$a, $b])->whereNotNull('news_articles.author_id')
            ->groupBy('news_articles.author_id')->selectRaw('news_articles.author_id as id, COUNT(*) as n')->pluck('n', 'id');

        $ids = $terbit->keys()->merge($pembaca->keys())->merge($komentar->keys())->unique();
        $user = User::query()->with('newsAuthor')->whereKey($ids)->get()->keyBy('id');

        return $ids->map(fn ($id) => [
            'nama' => (string) ($user[$id]->newsAuthor->nama ?? $user[$id]->name ?? '—'),
            'terbit' => (int) ($terbit[$id] ?? 0), 'pembaca' => (int) ($pembaca[$id] ?? 0), 'komentar' => (int) ($komentar[$id] ?? 0),
        ])->sortByDesc(fn ($r) => [$r['terbit'], $r['pembaca']])->values()->all();
    }

    /**
     * Main section of each article; sub-sections are listed under their own name.
     *
     * @return list<array{nama: string, terbit: int, pembaca: int}>
     */
    public function perRubrik(string $dari, string $sampai): array
    {
        [$a, $b] = self::batas($dari, $sampai);
        $terbit = $this->terbit($a, $b)->groupBy('category_id')->selectRaw('category_id, COUNT(*) as n')->pluck('n', 'category_id');
        $pembaca = DB::table('news_article_views')->join('news_articles', 'news_articles.id', '=', 'news_article_views.article_id')
            ->whereBetween('news_article_views.tanggal', [$dari, $sampai])
            ->groupBy('news_articles.category_id')->selectRaw('news_articles.category_id as id, SUM(news_article_views.jumlah) as n')->pluck('n', 'id');
        $ids = $terbit->keys()->merge($pembaca->keys())->unique();
        $rubrik = Category::query()->with('parent')->whereKey($ids)->get()->keyBy('id');

        return $ids->map(fn ($id) => [
            'nama' => isset($rubrik[$id]) ? $rubrik[$id]->path() : '—',
            'terbit' => (int) ($terbit[$id] ?? 0), 'pembaca' => (int) ($pembaca[$id] ?? 0),
        ])->sortByDesc(fn ($r) => [$r['pembaca'], $r['terbit']])->values()->all();
    }

    /** @return list<array{judul: string, rubrik: string, penulis: string, terbit: Carbon|null, pembaca: int}> */
    public function terpopuler(string $dari, string $sampai, int $limit = 50): array
    {
        $baris = DB::table('news_article_views')->whereBetween('tanggal', [$dari, $sampai])
            ->groupBy('article_id')->selectRaw('article_id, SUM(jumlah) as n')->orderByDesc('n')->orderBy('article_id')->limit($limit)->get();
        $artikel = Article::query()->withTrashed()->with(['category.parent', 'author.newsAuthor'])->whereKey($baris->pluck('article_id'))->get()->keyBy('id');

        return $baris->filter(fn ($r) => $artikel->has($r->article_id))->map(function ($r) use ($artikel) {
            $a = $artikel[$r->article_id];

            return ['judul' => $a->judul, 'rubrik' => (string) $a->category?->nama, 'penulis' => (string) $a->byline(), 'terbit' => $a->diterbitkan_at, 'pembaca' => (int) $r->n];
        })->values()->all();
    }

    /** @return list<array{nama: string, slot: string, tayang: int, klik: int, ctr: float|null}> */
    public function iklan(string $dari, string $sampai): array
    {
        $baris = DB::table('news_ad_stats')->whereBetween('tanggal', [$dari, $sampai])
            ->groupBy('ad_id')->selectRaw('ad_id, SUM(tayang) as tayang, SUM(klik) as klik')->get();
        $iklan = Ad::query()->whereKey($baris->pluck('ad_id'))->get()->keyBy('id');

        return $baris->filter(fn ($r) => $iklan->has($r->ad_id))->map(fn ($r) => [
            'nama' => $iklan[$r->ad_id]->nama, 'slot' => $iklan[$r->ad_id]->slot,
            'tayang' => (int) $r->tayang, 'klik' => (int) $r->klik,
            'ctr' => (int) $r->tayang > 0 ? round((int) $r->klik / (int) $r->tayang * 100, 2) : null,
        ])->sortByDesc('tayang')->values()->all();
    }

    /** @return Builder<Article> */
    private function terbit(Carbon $a, Carbon $b): Builder
    {
        return Article::query()->tayang()->whereBetween('diterbitkan_at', [$a, $b]);
    }
}

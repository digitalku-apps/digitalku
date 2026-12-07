<?php

declare(strict_types=1);

namespace App\News\Statistik;

use App\News\Artikel\Models\Article;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Read statistics (spec 40 §9): one read per visitor per article per day, bots
 * ignored. Visitors are recognised by a keyed hash of IP + user agent kept only
 * in the cache for the day; the raw IP is never stored.
 */
class Pembaca
{
    public const BOT = '/bot|crawl|spider|slurp|archiver|facebookexternalhit|whatsapp|telegram|preview|curl|wget|python|httpclient|okhttp|headless|lighthouse|pingdom|uptime/i';

    public const CACHE_POPULER = 600;

    public static function bot(?string $ua): bool
    {
        return $ua === null || trim($ua) === '' || preg_match(self::BOT, $ua) === 1;
    }

    /** Count a read; false when it is a bot, a repeat visit today or the article is not live. */
    public function catat(Article $artikel, ?string $ip, ?string $ua): bool
    {
        if (self::bot($ua) || ! $artikel->tayang()) {
            return false;
        }

        $hari = $this->hariIni();
        $pengunjung = hash_hmac('sha256', ($ip ?? '').'|'.$ua.'|'.$hari, (string) config('app.key'));
        if (! Cache::add('news.baca.'.$artikel->id.'.'.$pengunjung, 1, now()->addDay())) {
            return false;
        }

        DB::transaction(function () use ($artikel, $hari) {
            $baris = DB::table('news_article_views')->where('article_id', $artikel->id)->where('tanggal', $hari);
            if ($baris->increment('jumlah') === 0) {
                DB::table('news_article_views')->insertOrIgnore(['article_id' => $artikel->id, 'tanggal' => $hari, 'jumlah' => 0]);
                $baris->increment('jumlah');
            }
            Article::query()->whereKey($artikel->id)->increment('jumlah_baca');
        });

        return true;
    }

    /**
     * Most-read live article ids over the last 1/7/30 days, cached briefly.
     *
     * @return list<int>
     */
    public function populer(int $limit = 5, int $hari = 7): array
    {
        return Cache::remember("news.populer.$hari.$limit", self::CACHE_POPULER, fn () => DB::table('news_article_views')
            ->join('news_articles', 'news_articles.id', '=', 'news_article_views.article_id')
            ->where('news_article_views.tanggal', '>=', $this->mulai($hari))
            ->where('news_articles.status', Article::TERBIT)->where('news_articles.diterbitkan_at', '<=', now())
            ->whereNull('news_articles.deleted_at')
            ->groupBy('news_article_views.article_id')
            ->orderByRaw('SUM(news_article_views.jumlah) DESC')->orderBy('news_article_views.article_id', 'desc')
            ->limit($limit)->pluck('news_article_views.article_id')->map(fn ($id) => (int) $id)->all());
    }

    /** Reads summed over the last $hari days (1 = today). */
    public function total(int $hari = 1): int
    {
        return (int) DB::table('news_article_views')->where('tanggal', '>=', $this->mulai($hari))->sum('jumlah');
    }

    /**
     * Most-read articles with their read count over the period.
     *
     * @return list<array{article: Article, jumlah: int}>
     */
    public function terbaca(int $limit = 5, int $hari = 7): array
    {
        $baris = DB::table('news_article_views')->where('tanggal', '>=', $this->mulai($hari))
            ->groupBy('article_id')->selectRaw('article_id, SUM(jumlah) as jumlah')
            ->orderByDesc('jumlah')->limit($limit)->get();
        $artikel = Article::query()->whereKey($baris->pluck('article_id'))->get()->keyBy('id');

        return $baris->filter(fn ($b) => $artikel->has($b->article_id))
            ->map(fn ($b) => ['article' => $artikel[$b->article_id], 'jumlah' => (int) $b->jumlah])->values()->all();
    }

    public function hariIni(): string
    {
        return Carbon::now((string) config('app.timezone'))->toDateString();
    }

    private function mulai(int $hari): string
    {
        return Carbon::now((string) config('app.timezone'))->subDays(max(1, $hari) - 1)->toDateString();
    }
}

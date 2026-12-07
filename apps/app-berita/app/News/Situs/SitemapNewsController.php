<?php

declare(strict_types=1);

namespace App\News\Situs;

use App\News\Artikel\Models\Article;
use Digitalku\Core\Localization\Locales;
use Illuminate\Http\Response;

/** Google News sitemap: live articles from the last 48 hours, at most 1000 (spec 40 §1). */
class SitemapNewsController
{
    public function __invoke(): Response
    {
        abort_unless((bool) setting('seo.indexing.indexable', true), 404);

        $xml = view('news::feed.sitemap-news', [
            'publikasi' => (string) (setting('berita.media.nama_google_news') ?: setting('general.identity.name', config('app.name'))),
            'bahasa' => strtolower(explode('_', Locales::default())[0]),
            'artikel' => Article::query()->tayang()->where('noindex', false)->with('category')
                ->where('diterbitkan_at', '>=', now()->subHours(Seo::NEWS_JAM))->latest('diterbitkan_at')->limit(1000)->get(),
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}

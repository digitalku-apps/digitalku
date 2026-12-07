<?php

declare(strict_types=1);

namespace App\News\Situs;

use App\News\Artikel\Models\Article;
use App\News\Halaman\Models\Page;
use App\News\Penulis\Models\Author;
use App\News\Support\Url;
use App\News\Taksonomi\Models\Category;
use App\News\Taksonomi\Models\Topic;
use Digitalku\Core\Localization\Locales;
use Digitalku\Modules\Seo\Sitemap\SitemapBuilder;
use Digitalku\Modules\Seo\Sitemap\SitemapEntry;
use Digitalku\Modules\Seo\Sitemap\SitemapRegistry;
use Illuminate\Support\Facades\Storage;

/**
 * News SEO (spec 40 §1): schema.org NewsArticle + breadcrumbs, sitemap
 * sources (module-seo) and the Google News sitemap.
 */
final class Seo
{
    /** Google News only takes articles from the last two days. */
    public const NEWS_JAM = 48;

    public static function register(SitemapRegistry $sitemap): void
    {
        // Content is single-language: entries exist for the default language only.
        $only = fn (\Closure $url) => SitemapEntry::url(fn (string $locale) => $locale === Locales::default() ? $url($locale) : null);

        $sitemap
            ->add('news.artikel', fn () => Article::query()->tayang()->where('noindex', false)->with('category')->latest('diterbitkan_at')->lazy()
                ->map(fn (Article $a) => $only(fn (string $l) => Portal::artikelUrl($a, $l))->lastModified($a->updated_at)->priority(0.8)))
            ->add('news.rubrik', fn () => Category::query()->aktif()->lazy()
                ->map(fn (Category $c) => $only(fn (string $l) => Url::to('rubrik', ['rubrik' => $c->slug], $l))->lastModified($c->updated_at)->changeFrequency('hourly')->priority(0.6)))
            ->add('news.topik', fn () => Topic::query()->aktif()->lazy()
                ->map(fn (Topic $t) => $only(fn (string $l) => Url::to('topik', ['slug' => $t->slug], $l))->lastModified($t->updated_at)->priority(0.5)))
            ->add('news.penulis', fn () => Author::query()->lazy()
                ->map(fn (Author $p) => $only(fn (string $l) => Url::to('penulis', ['slug' => $p->slug], $l))->lastModified($p->updated_at)->priority(0.4)))
            ->add('news.halaman', fn () => Page::query()->terbit()->lazy()
                ->map(fn (Page $p) => $only(fn (string $l) => Url::to('halaman', ['slug' => $p->slug], $l))->lastModified($p->updated_at)->priority(0.3)))
            ->extra('news.google', fn () => (bool) setting('seo.indexing.indexable', true) ? route('sitemap.news') : null);
    }

    /** Drop cached sitemaps after articles change (module-seo caches them). */
    public static function segarkan(): void
    {
        rescue(fn () => app(SitemapBuilder::class)->flush(), report: false);
    }

    /**
     * schema.org NewsArticle and BreadcrumbList for an article page.
     *
     * @return list<array<string, mixed>>
     */
    public static function artikel(Article $a, string $url): array
    {
        $site = (string) setting('general.identity.name', config('app.name'));
        $profil = $a->byline_tamu ? null : $a->author?->newsAuthor;
        $penulis = $a->byline();
        $gambar = self::absolut($a->gambarUrl());
        $logo = self::absolut((string) setting('branding.logos.logo_light', '') ?: null);

        $artikel = array_filter([
            '@type' => 'NewsArticle',
            'headline' => mb_substr($a->judul_seo ?: $a->judul, 0, 110),
            'description' => $a->ringkasan,
            'image' => $gambar !== null ? [$gambar] : null,
            'datePublished' => $a->diterbitkan_at?->toAtomString(),
            'dateModified' => ($a->updated_at ?? $a->diterbitkan_at)?->toAtomString(),
            'author' => $penulis !== null ? [array_filter(['@type' => 'Person', 'name' => $penulis, 'url' => $profil !== null ? Url::to('penulis', ['slug' => $profil->slug]) : null])] : null,
            'publisher' => array_filter(['@type' => 'Organization', 'name' => $site, 'logo' => $logo !== null ? ['@type' => 'ImageObject', 'url' => $logo] : null]),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'articleSection' => $a->category?->nama,
            'keywords' => $a->relationLoaded('tags') && $a->tags->isNotEmpty() ? $a->tags->pluck('nama')->implode(', ') : null,
            'inLanguage' => str_replace('_', '-', Locales::default()),
        ], fn ($v) => $v !== null && $v !== '');

        $jejak = [['name' => __('news::news.situs.beranda'), 'item' => Url::to('home')]];
        foreach (array_filter([$a->category?->parent, $a->category]) as $c) {
            $jejak[] = ['name' => $c->nama, 'item' => Url::to('rubrik', ['rubrik' => $c->slug])];
        }
        $jejak[] = ['name' => $a->judul, 'item' => $url];

        return [$artikel, [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $j, int $i) => ['@type' => 'ListItem', 'position' => $i + 1] + $j, $jejak, array_keys($jejak)),
        ]];
    }

    public static function absolut(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $url) === 1) {
            return $url;
        }

        return str_starts_with($url, '/') ? url($url) : Storage::disk('public')->url($url);
    }
}

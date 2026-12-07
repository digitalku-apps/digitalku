<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Galeri\Models\Album;
use App\Desa\Halaman\Models\Halaman;
use App\Desa\Kabar\Models\Kabar;
use App\Desa\Kabar\Models\Kategori;
use App\Desa\Pemerintahan\Models\Lembaga;
use App\Desa\Potensi\Models\Potensi;
use App\Desa\Potensi\Models\Umkm;
use App\Desa\Support\Url;
use Digitalku\Core\Localization\Locales;
use Digitalku\Modules\Seo\Sitemap\SitemapBuilder;
use Digitalku\Modules\Seo\Sitemap\SitemapEntry;
use Digitalku\Modules\Seo\Sitemap\SitemapRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Village SEO (spec 50 §1): sitemap sources (module-seo), schema.org NewsArticle + breadcrumbs for news, and
 * GovernmentOrganization as the default organisation type of the home page.
 */
final class Seo
{
    /** Site pages that exist in every active language: route => [priority, change frequency]. */
    private const HALAMAN_TETAP = [
        'home' => [1.0, 'daily'], 'profil' => [0.7, 'monthly'], 'pemerintahan' => [0.6, 'monthly'], 'lembaga' => [0.5, 'monthly'],
        'kabar' => [0.8, 'daily'], 'pengumuman' => [0.6, 'daily'], 'agenda' => [0.6, 'weekly'], 'potensi' => [0.6, 'monthly'],
        'umkm' => [0.6, 'weekly'], 'galeri' => [0.5, 'weekly'], 'transparansi' => [0.6, 'monthly'], 'transparansi.dokumen' => [0.5, 'monthly'],
        'statistik' => [0.5, 'monthly'], 'layanan' => [0.6, 'monthly'], 'pengaduan' => [0.5, 'weekly'], 'kontak' => [0.4, 'yearly'],
    ];

    public static function register(SitemapRegistry $sitemap): void
    {
        // Village content is single-language: entries exist for the default language only.
        $only = fn (\Closure $url) => SitemapEntry::url(fn (string $locale) => $locale === Locales::default() ? $url($locale) : null);
        $konten = fn (string $route, Model $m, float $prioritas) => $only(fn (string $l) => Url::to($route, ['slug' => $m->getAttribute('slug')], $l))
            ->lastModified($m->getAttribute('updated_at'))->priority($prioritas);

        $sitemap
            ->add('desa.halaman_tetap', fn () => collect(self::HALAMAN_TETAP)
                ->map(fn (array $p, string $route) => SitemapEntry::url(fn (string $l) => Url::to($route, [], $l))->priority($p[0])->changeFrequency($p[1]))->values())
            ->add('desa.kabar', fn () => Kabar::query()->tayang()->latest('diterbitkan_at')->lazy()
                ->map(fn (Kabar $k) => $only(fn (string $l) => Situs::kabarUrl($k, $l))->lastModified($k->updated_at)->priority(0.8)))
            ->add('desa.kategori', fn () => Kategori::query()->lazy()->map(fn (Kategori $k) => $konten('kabar.kategori', $k, 0.5)))
            ->add('desa.halaman', fn () => Halaman::query()->terbit()->lazy()->map(fn (Halaman $h) => $konten('halaman', $h, 0.4)))
            ->add('desa.potensi', fn () => Potensi::query()->aktif()->lazy()->map(fn (Potensi $p) => $konten('potensi.show', $p, 0.6)))
            ->add('desa.umkm', fn () => Umkm::query()->aktif()->lazy()->map(fn (Umkm $u) => $konten('umkm.show', $u, 0.5)))
            ->add('desa.album', fn () => Album::query()->aktif()->lazy()->map(fn (Album $a) => $konten('galeri.album', $a, 0.4)))
            ->add('desa.lembaga', fn () => Lembaga::query()->aktif()->lazy()->map(fn (Lembaga $g) => $konten('lembaga.show', $g, 0.4)));
    }

    /** Drop cached sitemaps after public content changes (module-seo caches them). */
    public static function segarkan(): void
    {
        rescue(fn () => app(SitemapBuilder::class)->flush(), report: false);
    }

    /**
     * schema.org NewsArticle and BreadcrumbList for a news page.
     *
     * @return list<array<string, mixed>>
     */
    public static function kabar(Kabar $k, string $url): array
    {
        $site = (string) setting('general.identity.name', config('app.name'));
        $gambar = self::absolut($k->gambarUrl());
        $logo = self::absolut((string) setting('branding.logos.logo_light', '') ?: null);

        $artikel = array_filter([
            '@type' => 'NewsArticle',
            'headline' => mb_substr($k->judul, 0, 110),
            'description' => $k->ringkasan,
            'image' => $gambar !== null ? [$gambar] : null,
            'datePublished' => $k->diterbitkan_at?->toAtomString(),
            'dateModified' => ($k->updated_at ?? $k->diterbitkan_at)?->toAtomString(),
            'author' => $k->penulis !== null ? [['@type' => 'Person', 'name' => $k->penulis->name]] : [['@type' => 'GovernmentOrganization', 'name' => $site]],
            'publisher' => array_filter(['@type' => 'GovernmentOrganization', 'name' => $site, 'url' => url('/'), 'logo' => $logo !== null ? ['@type' => 'ImageObject', 'url' => $logo] : null]),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'articleSection' => $k->kategori?->nama,
            'inLanguage' => str_replace('_', '-', Locales::default()),
        ], fn ($v) => $v !== null && $v !== '');

        $jejak = [
            ['name' => __('desa::desa.situs.menu_beranda'), 'item' => Url::to('home')],
            ['name' => __('desa::desa.situs.menu_kabar'), 'item' => Url::to('kabar')],
        ];
        if ($k->kategori !== null) {
            $jejak[] = ['name' => $k->kategori->nama, 'item' => Url::to('kabar.kategori', ['slug' => $k->kategori->slug])];
        }
        $jejak[] = ['name' => $k->judul, 'item' => $url];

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

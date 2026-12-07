<?php

use App\News\Penulis\Models\Author;
use App\News\Taksonomi\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
});

it('describes articles with NewsArticle and breadcrumb structured data', function () {
    $nasional = Category::query()->create(['nama' => 'Nasional', 'slug' => 'nasional']);
    $politik = Category::query()->create(['nama' => 'Politik', 'slug' => 'politik', 'parent_id' => $nasional->id]);
    $rina = newsUser('penulis');
    Author::query()->create(['user_id' => $rina->id, 'nama' => 'Rina K.', 'slug' => 'rina-k']);
    artikelTayang('Sidang Kabinet', $politik, ['author_id' => $rina->id, 'gambar' => 'https://cdn.test/a.jpg']);

    $html = $this->get('/politik/sidang-kabinet')->assertOk()->getContent();
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    $schemas = collect($m[1])->map(fn ($j) => json_decode($j, true))->keyBy('@type');

    expect($schemas['NewsArticle'])->toMatchArray(['headline' => 'Sidang Kabinet', 'image' => ['https://cdn.test/a.jpg'], 'articleSection' => 'Politik'])
        ->and($schemas['NewsArticle']['author'][0])->toMatchArray(['name' => 'Rina K.', 'url' => url('/penulis/rina-k')])
        ->and(collect($schemas['BreadcrumbList']['itemListElement'])->pluck('name')->all())->toBe(['Beranda', 'Nasional', 'Politik', 'Sidang Kabinet'])
        ->and($html)->toContain('max-image-preview:large')->toContain('rel="canonical" href="'.url('/politik/sidang-kabinet').'"');
});

it('lists live articles in the sitemap and recent ones in the Google News sitemap', function () {
    $rubrik = Category::query()->create(['nama' => 'Nasional', 'slug' => 'nasional']);
    artikelTayang('Baru Saja', $rubrik);
    artikelTayang('Minggu Lalu', $rubrik, [], 60 * 24 * 7);
    artikelTayang('Tersembunyi', $rubrik, ['noindex' => true]);
    artikelTayang('Belum Terbit', $rubrik, ['status' => 'draf']);
    settings()->set('berita.media.nama_google_news', 'Kabar Uji');

    $sitemap = $this->get('/sitemap-id-1.xml')->assertOk()->getContent();
    expect($sitemap)->toContain(url('/nasional/baru-saja'))->toContain(url('/nasional/minggu-lalu'))->toContain(url('/nasional'))
        ->not->toContain('tersembunyi')->not->toContain('belum-terbit');

    $news = $this->get('/sitemap-news.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
    expect($news)->toContain('<loc>'.url('/nasional/baru-saja').'</loc>')->toContain('<news:name>Kabar Uji</news:name>')
        ->not->toContain('minggu-lalu')->not->toContain('tersembunyi');
    expect($this->get('/robots.txt')->getContent())->toContain('Sitemap: '.url('/sitemap-news.xml'));
});

<?php

use App\News\Artikel\Models\Article;
use App\News\Situs\Portal;
use App\News\Statistik\Pembaca;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
});

const UA = 'Mozilla/5.0 (X11; Linux x86_64) Firefox/140.0';

it('counts one read per visitor per day, ignores bots and articles that are not live', function () {
    $a = artikelTayang('Banjir Jakarta');
    $draf = artikelTayang('Masih Draf', null, ['status' => Article::DRAF]);

    $this->withHeader('User-Agent', UA)->post('/baca/'.$a->id)->assertNoContent();
    $this->withHeader('User-Agent', UA)->post('/baca/'.$a->id)->assertNoContent();
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->withHeader('User-Agent', UA)->post('/baca/'.$a->id);
    $this->withHeader('User-Agent', 'Googlebot/2.1 (+http://www.google.com/bot.html)')->post('/baca/'.$a->id);
    $this->withHeader('User-Agent', UA)->post('/baca/'.$draf->id)->assertNoContent();
    $this->withHeader('User-Agent', UA)->post('/baca/999')->assertNoContent();

    expect($a->fresh()->jumlah_baca)->toBe(2)->and($draf->fresh()->jumlah_baca)->toBe(0)
        ->and(DB::table('news_article_views')->where('article_id', $a->id)->value('jumlah'))->toBe(2)
        ->and(DB::table('news_article_views')->count())->toBe(1);
    // No raw IP is kept anywhere in the database.
    expect(DB::table('news_article_views')->get()->toJson())->not->toContain('10.0.0.9');
});

it('adds the read beacon to live article pages only', function () {
    $a = artikelTayang('Rupiah Menguat');
    $this->get('/nasional/rupiah-menguat')->assertOk()->assertSee('sendBeacon', false)->assertSee('"/baca/'.$a->id.'"', false);

    $draf = artikelTayang('Draf Rahasia', null, ['status' => Article::DRAF]);
    $this->actingAs(newsUser('admin'))->get('/nasional/draf-rahasia')->assertOk()->assertDontSee('sendBeacon', false);
});

it('ranks popular articles by reads over the period and tops up with the latest', function () {
    $lama = artikelTayang('Berita Lama', null, [], 60 * 24 * 10);
    $ramai = artikelTayang('Berita Ramai', null, [], 120);
    $baru = artikelTayang('Berita Baru', null, [], 5);
    $hari = app(Pembaca::class)->hariIni();
    DB::table('news_article_views')->insert([
        ['article_id' => $ramai->id, 'tanggal' => $hari, 'jumlah' => 50],
        ['article_id' => $lama->id, 'tanggal' => now()->subDays(9)->toDateString(), 'jumlah' => 500],
        ['article_id' => $lama->id, 'tanggal' => $hari, 'jumlah' => 5],
    ]);

    expect(app(Portal::class)->populer(3)->pluck('judul')->all())->toBe(['Berita Ramai', 'Berita Lama', 'Berita Baru']);
    Cache::flush();
    expect(app(Portal::class)->populer(1, 30)->pluck('judul')->all())->toBe(['Berita Lama']);

    $ramai->update(['status' => Article::ARSIP]);
    Cache::flush();
    expect(app(Portal::class)->populer(1)->pluck('judul')->all())->toBe(['Berita Lama']);
});

it('shows newsroom widgets on the dashboard to editors, not to writers', function () {
    $a = artikelTayang('Sudah Terbit', null, ['author_id' => ($editor = newsUser('editor'))->id]);
    artikelTayang('Perlu Review', null, ['status' => Article::REVIEW]);
    DB::table('news_article_views')->insert(['article_id' => $a->id, 'tanggal' => app(Pembaca::class)->hariIni(), 'jumlah' => 7]);

    $this->actingAs($editor)->get(route('dk.admin.dashboard'))->assertOk()
        ->assertSee('data-news-widget="ringkasan"', false)->assertSee('data-news-widget="terbaca"', false)->assertSee('data-news-widget="produksi"', false)
        ->assertSee('Sudah Terbit')->assertSee($editor->name);

    $this->actingAs(newsUser('penulis'))->get(route('dk.admin.dashboard'))->assertOk()->assertDontSee('data-news-widget', false);
});

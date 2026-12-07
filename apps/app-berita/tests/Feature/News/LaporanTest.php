<?php

use App\News\Artikel\Models\Article;
use App\News\Iklan\Models\Ad;
use App\News\Komentar\Models\Comment;
use App\News\Laporan\Laporan;
use App\News\Laporan\Livewire\LaporanBerita;
use App\News\Situs\Portal;
use App\News\Statistik\Pembaca;
use App\News\Taksonomi\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
});

it('reports output, readers and comments per author and section for the period only', function () {
    $ani = newsUser('penulis', ['name' => 'Ani']);
    $budi = newsUser('penulis', ['name' => 'Budi']);
    $ekonomi = Category::query()->create(['nama' => 'Ekonomi', 'slug' => 'ekonomi']);
    $a1 = artikelTayang('Satu', $ekonomi, ['author_id' => $ani->id]);
    artikelTayang('Dua', null, ['author_id' => $ani->id]);
    $lama = artikelTayang('Lama', $ekonomi, ['author_id' => $budi->id], 60 * 24 * 40);
    artikelTayang('Draf', $ekonomi, ['author_id' => $budi->id, 'status' => Article::DRAF]);
    $hari = app(Pembaca::class)->hariIni();
    DB::table('news_article_views')->insert([
        ['article_id' => $a1->id, 'tanggal' => $hari, 'jumlah' => 12],
        ['article_id' => $lama->id, 'tanggal' => $hari, 'jumlah' => 30],
        ['article_id' => $lama->id, 'tanggal' => now()->subDays(40)->toDateString(), 'jumlah' => 999],
    ]);
    Comment::query()->create(['article_id' => $a1->id, 'nama' => 'X', 'email' => 'x@x.test', 'isi' => 'ok', 'status' => Comment::TERBIT]);
    Comment::query()->create(['article_id' => $a1->id, 'nama' => 'Y', 'email' => 'y@x.test', 'isi' => 'spam', 'status' => Comment::SPAM]);

    $l = app(Laporan::class);
    [$dari, $sampai] = [Carbon::now(Portal::zona())->subDays(29)->toDateString(), $hari];

    expect($l->ringkasan($dari, $sampai))->toMatchArray(['terbit' => 2, 'pembaca' => 42, 'komentar' => 1])
        ->and($l->perPenulis($dari, $sampai))->toBe([
            ['nama' => 'Ani', 'terbit' => 2, 'pembaca' => 12, 'komentar' => 1],
            ['nama' => 'Budi', 'terbit' => 0, 'pembaca' => 30, 'komentar' => 0],
        ])
        ->and($l->perRubrik($dari, $sampai))->toBe([
            ['nama' => 'Ekonomi', 'terbit' => 1, 'pembaca' => 42],
            ['nama' => 'Nasional', 'terbit' => 1, 'pembaca' => 0],
        ])
        ->and(array_column($l->terpopuler($dari, $sampai), 'judul'))->toBe(['Lama', 'Satu'])
        ->and(array_sum(array_column($l->harian($dari, $sampai), 'terbit')))->toBe(2);
});

it('shows the ads report with CTR, limits the ads role to it and exports the open tab', function () {
    $ad = Ad::query()->create(['nama' => 'Banner', 'slot' => 'header', 'tipe' => Ad::GAMBAR, 'gambar' => 'a.png']);
    DB::table('news_ad_stats')->insert(['ad_id' => $ad->id, 'tanggal' => app(Pembaca::class)->hariIni(), 'tayang' => 200, 'klik' => 5]);

    expect(app(Laporan::class)->iklan(now()->subDay()->toDateString(), app(Pembaca::class)->hariIni()))
        ->toBe([['nama' => 'Banner', 'slot' => 'header', 'tayang' => 200, 'klik' => 5, 'ctr' => 2.5]]);

    $this->actingAs(newsUser('penulis'))->get(route('dk.news.admin.laporan'))->assertForbidden();

    $this->actingAs(newsUser('iklan'));
    $this->get(route('dk.news.admin.laporan'))->assertOk();
    Livewire::test(LaporanBerita::class)->assertSet('tab', 'iklan')->call('pilihTab', 'penulis')->assertSet('tab', 'iklan')
        ->assertSee('Banner')->assertSee('2.5%')->assertDontSee('data-tab="penulis"', false);

    $this->actingAs(newsUser('pemimpin-redaksi'));
    Livewire::test(LaporanBerita::class)->assertSet('tab', 'ringkasan')->assertSee('data-ringkasan-pembaca', false)
        ->call('pilihTab', 'iklan')->call('ekspor')->assertFileDownloaded('laporan-berita-iklan-'.Carbon::now(Portal::zona())->subDays(29)->toDateString().'-'.app(Pembaca::class)->hariIni().'.xlsx');
});

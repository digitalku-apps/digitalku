<?php

use App\News\Artikel\Models\Article;
use App\News\Halaman\Mail\PesanKontak;
use App\News\Halaman\Models\Page;
use App\News\Penulis\Models\Author;
use App\News\Taksonomi\Livewire\RubrikForm;
use App\News\Taksonomi\Models\Category;
use App\News\Taksonomi\Models\Tag;
use App\News\Taksonomi\Models\Topic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
});

it('shows live articles on the home page, never drafts or scheduled ones', function () {
    $nasional = Category::query()->create(['nama' => 'Nasional', 'slug' => 'nasional']);
    artikelTayang('Headline Hari Ini', $nasional, ['headline' => true, 'breaking' => true]);
    artikelTayang('Berita Biasa', $nasional);
    artikelTayang('Masih Draf', $nasional, ['status' => Article::DRAF]);
    artikelTayang('Besok Terbit', $nasional, [], -60 * 24);

    $this->get('/')->assertOk()->assertSee('data-home-headline', false)->assertSee('Headline Hari Ini')->assertSee('Berita Biasa')
        ->assertSee('data-portal-breaking', false)->assertSee('data-home-rubrik', false)
        ->assertDontSee('Masih Draf')->assertDontSee('Besok Terbit');
});

it('opens articles at their canonical URL and redirects old slugs and wrong paths', function () {
    $ekonomi = Category::query()->create(['nama' => 'Ekonomi', 'slug' => 'ekonomi']);
    $a = artikelTayang('Rupiah Menguat', $ekonomi, ['dateline' => 'JAKARTA <X>']);
    $a->tags()->attach(Tag::query()->create(['nama' => 'Kurs', 'slug' => 'kurs']));

    $this->get('/ekonomi/rupiah-menguat')->assertOk()->assertSee('data-artikel-detail="'.$a->id.'"', false)->assertSee('<p><strong class="dateline">JAKARTA &lt;X&gt;</strong> — Isi Rupiah Menguat.', false)
        ->assertSee('/tag/kurs', false)->assertSee('data-bagikan', false)->assertSee('og:type', false);
    $this->get('/nasional/rupiah-menguat')->assertRedirect('/ekonomi/rupiah-menguat')->assertStatus(301);

    $a->update(['slug' => 'rupiah-menguat-tajam']);
    $this->get('/ekonomi/rupiah-menguat')->assertStatus(301)->assertRedirect('/ekonomi/rupiah-menguat-tajam');

    settings()->set('berita.redaksi.format_url', 'tanggal');
    $t = $a->diterbitkan_at->copy()->timezone((string) setting('general.regional.timezone', config('app.timezone')));
    $this->get('/ekonomi/rupiah-menguat-tajam')->assertStatus(301)->assertRedirect('/berita/'.$t->format('Y/m/d').'/rupiah-menguat-tajam');
    $this->get('/berita/'.$t->format('Y/m/d').'/rupiah-menguat-tajam')->assertOk();
    $this->get('/ekonomi/tidak-ada')->assertNotFound();
});

it('hides unpublished articles from the public but lets the newsroom preview them', function () {
    $a = artikelTayang('Draf Rahasia', null, ['status' => Article::DRAF]);

    $this->get('/nasional/draf-rahasia')->assertNotFound();
    $this->actingAs(newsUser('editor'))->get('/nasional/draf-rahasia')->assertOk()->assertSee('data-pratinjau', false)->assertSee('noindex', false);
    $this->actingAs(newsUser('penulis'))->get('/nasional/draf-rahasia')->assertNotFound();
});

it('lists articles per section (with sub-sections), tag, topic and author', function () {
    $nasional = Category::query()->create(['nama' => 'Nasional', 'slug' => 'nasional']);
    $politik = Category::query()->create(['nama' => 'Politik', 'slug' => 'politik', 'parent_id' => $nasional->id]);
    $olahraga = Category::query()->create(['nama' => 'Olahraga', 'slug' => 'olahraga']);
    $a = artikelTayang('Sidang Kabinet', $politik);
    artikelTayang('Final Liga', $olahraga);

    $this->get('/nasional')->assertOk()->assertSee('Sidang Kabinet')->assertDontSee('Final Liga');
    $this->get('/politik')->assertOk()->assertSee('Sidang Kabinet');
    $this->get('/tidak-ada')->assertNotFound();

    $topik = Topic::query()->create(['judul' => 'Pemilu 2029', 'slug' => 'pemilu-2029']);
    $a->topics()->attach($topik);
    $this->get('/topik/pemilu-2029')->assertOk()->assertSee('Sidang Kabinet')->assertDontSee('Final Liga');

    $rina = newsUser('penulis');
    Author::query()->create(['user_id' => $rina->id, 'nama' => 'Rina K.', 'slug' => 'rina-k', 'bio' => 'Wartawan politik.']);
    $a->update(['author_id' => $rina->id]);
    $this->get('/penulis/rina-k')->assertOk()->assertSee('Sidang Kabinet')->assertSee('Wartawan politik.');
    $this->get('/politik/sidang-kabinet')->assertSee('/penulis/rina-k', false);
});

it('searches titles and summaries, and shows the daily index', function () {
    artikelTayang('Gempa Guncang Cianjur');
    artikelTayang('Harga Cabai Naik', null, [], 60 * 24 * 2);

    $this->get('/cari?q=gempa')->assertOk()->assertSee('Gempa Guncang Cianjur')->assertDontSee('Harga Cabai Naik');
    $this->get('/cari?q=g')->assertOk()->assertSee('data-list-kosong', false);

    $zona = (string) setting('general.regional.timezone', config('app.timezone'));
    $this->get('/indeks')->assertOk()->assertSee('Gempa Guncang Cianjur')->assertDontSee('Harga Cabai Naik');
    $this->get('/indeks?tanggal='.now($zona)->subDays(2)->format('Y-m-d'))->assertOk()->assertSee('Harga Cabai Naik');
});

it('serves static pages with the newsroom list and an RSS feed', function () {
    $u = newsUser('editor');
    Author::query()->create(['user_id' => $u->id, 'nama' => 'Budi Editor', 'slug' => 'budi', 'jabatan' => 'Redaktur', 'tampil_redaksi' => true]);
    Page::query()->create(['judul' => 'Redaksi', 'slug' => 'redaksi', 'isi' => '<p>Susunan redaksi.</p>', 'tampil_redaksi' => true]);
    Page::query()->create(['judul' => 'Draf Halaman', 'slug' => 'draf', 'terbit' => false]);

    $this->get('/halaman/redaksi')->assertOk()->assertSee('Susunan redaksi.')->assertSee('Budi Editor')->assertSee('Redaktur');
    $this->get('/halaman/draf')->assertNotFound();
    $this->get('/')->assertSee('/halaman/redaksi', false);

    artikelTayang('Berita RSS');
    artikelTayang('Rahasia SEO', null, ['noindex' => true]);
    $this->get('/rss')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')->assertSee('<title>Berita RSS</title>', false)->assertDontSee('Rahasia SEO');
    $this->get('/rss/nasional')->assertOk()->assertSee('Berita RSS');
});

it('sends contact messages to the newsroom and drops spam', function () {
    Mail::fake();
    settings()->set('general.identity.email', 'redaksi@x.test');
    $isi = ['nama' => 'Ani', 'email' => 'ani@x.test', 'subjek' => 'Koreksi', 'pesan' => 'Ada salah ketik di berita gempa.'];

    $this->get('/kontak')->assertOk()->assertSee('data-form-kontak', false)->assertSee('redaksi@x.test');
    $this->post('/kontak', $isi + ['situs_web' => 'http://spam.test'])->assertRedirect();
    Mail::assertNothingSent();
    $this->post('/kontak', ['nama' => 'Ani'])->assertSessionHasErrors(['email', 'pesan']);
    $this->post('/kontak', $isi)->assertRedirect()->assertSessionHas('status');
    Mail::assertSent(PesanKontak::class, fn (PesanKontak $m) => $m->hasTo('redaksi@x.test') && $m->hasReplyTo('ani@x.test'));
});

it('refuses section slugs that clash with fixed routes or languages', function () {
    $this->actingAs(newsUser('pemimpin-redaksi'));
    Livewire\Livewire::test(RubrikForm::class)->set('data.nama', 'Indeks')->set('data.slug', 'indeks')->call('submit')->assertHasErrors('data.slug');
    Livewire\Livewire::test(RubrikForm::class)->set('data.nama', 'EN')->call('submit')->assertHasNoErrors();
    expect(Category::query()->where('nama', 'EN')->value('slug'))->toBe('en-rubrik');
});

<?php

use App\News\Komentar\Livewire\KomentarTable;
use App\News\Komentar\Models\Block;
use App\News\Komentar\Models\Comment;
use App\News\Komentar\Notifications\KomentarMenunggu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
    $this->withoutMiddleware(ThrottleRequests::class);
});

function kirimKomentar($test, int $id, array $data = [])
{
    return $test->withHeader('User-Agent', 'Mozilla/5.0 Firefox/140.0')
        ->post('/komentar/'.$id, $data + ['nama' => 'Budi', 'email' => 'Budi@X.test', 'isi' => 'Komentar yang baik.']);
}

it('holds comments for moderation by default and sends moderators a single summary', function () {
    Notification::fake();
    $editor = newsUser('editor');
    $a = artikelTayang('Banjir Jakarta');

    kirimKomentar($this, $a->id)->assertRedirect('/nasional/banjir-jakarta#komentar')->assertSessionHas('komentar_status');
    kirimKomentar($this, $a->id, ['isi' => 'Komentar kedua.']);

    expect(Comment::query()->where('status', Comment::MENUNGGU)->count())->toBe(2)
        ->and(Comment::query()->first()->email)->toBe('budi@x.test');
    Notification::assertSentToTimes($editor, KomentarMenunggu::class, 1);
    $this->get('/nasional/banjir-jakarta')->assertSee('data-komentar-form', false)->assertDontSee('Komentar yang baik.');
});

it('shows comments instantly in direct mode unless they contain a banned word, as escaped plain text', function () {
    settings()->set('berita.komentar.mode', 'langsung');
    settings()->set('berita.komentar.kata_terlarang', "judi\nkata kasar");
    $a = artikelTayang('Banjir Jakarta');

    kirimKomentar($this, $a->id, ['isi' => "Baris <b>satu</b>\nhttps://contoh.test"]);
    kirimKomentar($this, $a->id, ['isi' => 'Ayo main JUDI online']);
    kirimKomentar($this, $a->id, ['isi' => 'Perjudian bukan kata terlarang persis']);

    expect(Comment::query()->orderBy('id')->pluck('status')->all())->toBe([Comment::TERBIT, Comment::MENUNGGU, Comment::TERBIT]);
    $this->get('/nasional/banjir-jakarta')->assertSee('Baris &lt;b&gt;satu&lt;/b&gt;<br />', false)
        ->assertDontSee('href="https://contoh.test"', false)->assertDontSee('JUDI online');
});

it('allows one reply level only and rejects honeypot, blocked and closed submissions', function () {
    settings()->set('berita.komentar.mode', 'langsung');
    $a = artikelTayang('Banjir Jakarta');
    kirimKomentar($this, $a->id);
    $induk = Comment::query()->first();

    kirimKomentar($this, $a->id, ['isi' => 'Balasan pertama.', 'parent_id' => $induk->id])->assertSessionHasNoErrors();
    $balasan = Comment::query()->latest('id')->first();
    expect($balasan->parent_id)->toBe($induk->id);
    kirimKomentar($this, $a->id, ['isi' => 'Balasan bertingkat.', 'parent_id' => $balasan->id])->assertSessionHasErrors('parent_id', null, 'komentar');
    $this->get('/nasional/banjir-jakarta')->assertSee('data-komentar-balasan="'.$balasan->id.'"', false);

    kirimKomentar($this, $a->id, ['isi' => 'Bot spam.', 'situs_web' => 'http://spam.test']);
    Block::query()->create(['jenis' => Block::EMAIL, 'nilai' => 'budi@x.test']);
    kirimKomentar($this, $a->id, ['isi' => 'Dari pengirim diblokir.']);
    expect(Comment::query()->where('isi', 'Bot spam.')->exists())->toBeFalse()
        ->and(Comment::query()->where('isi', 'Dari pengirim diblokir.')->value('status'))->toBe(Comment::SPAM);

    settings()->set('berita.komentar.tutup_hari', 1);
    $lama = artikelTayang('Berita Lama', null, [], 60 * 48);
    kirimKomentar($this, $lama->id)->assertSessionHasErrors('isi', null, 'komentar');
    $this->get('/nasional/berita-lama')->assertSee('data-komentar-tutup', false)->assertDontSee('data-komentar-form', false);

    $mati = artikelTayang('Tanpa Komentar', null, ['komentar' => false]);
    $this->get('/nasional/tanpa-komentar')->assertDontSee('data-komentar', false);
    settings()->set('berita.komentar.mode', 'nonaktif');
    $this->get('/nasional/banjir-jakarta')->assertDontSee('data-komentar', false);
    expect(Comment::query()->where('article_id', $mati->id)->count())->toBe(0);
});

it('lets editors moderate, bulk-moderate and block, but not writers', function () {
    $a = artikelTayang('Banjir Jakarta');
    $c1 = Comment::query()->create(['article_id' => $a->id, 'nama' => 'A', 'email' => 'a@x.test', 'isi' => 'Satu', 'ip' => '10.0.0.1']);
    $c2 = Comment::query()->create(['article_id' => $a->id, 'nama' => 'B', 'email' => 'b@x.test', 'isi' => 'Dua', 'ip' => '10.0.0.2']);
    $c3 = Comment::query()->create(['article_id' => $a->id, 'nama' => 'B', 'email' => 'b@x.test', 'isi' => 'Tiga', 'ip' => '10.0.0.3']);

    $this->actingAs(newsUser('penulis'))->get(route('dk.news.admin.komentar'))->assertForbidden();

    $this->actingAs(newsUser('editor'));
    $this->get(route('dk.news.admin.komentar'))->assertOk()->assertSee('data-news-blokir', false);
    Livewire::test(KomentarTable::class)->call('runAction', 'setujui', $c1->id);
    expect($c1->fresh()->status)->toBe(Comment::TERBIT);

    Livewire::test(KomentarTable::class)->call('runAction', 'blokir_email', $c2->id);
    expect(Block::query()->where('nilai', 'b@x.test')->exists())->toBeTrue()
        ->and($c3->fresh()->status)->toBe(Comment::SPAM);

    Livewire::test(KomentarTable::class)->set('selected', [$c1->id, $c2->id])->call('runBulkAction', 'delete');
    expect(Comment::query()->pluck('id')->all())->toBe([$c3->id]);
});

it('prunes spam older than 30 days, keeping newer spam and other comments', function () {
    $a = artikelTayang('Banjir Jakarta');
    $lama = Comment::query()->create(['article_id' => $a->id, 'nama' => 'S', 'email' => 's@x.test', 'isi' => 'Spam lama', 'status' => Comment::SPAM, 'ip' => '1.2.3.4']);
    $lama->forceFill(['updated_at' => now()->subDays(31)])->saveQuietly();
    Comment::query()->create(['article_id' => $a->id, 'nama' => 'S', 'email' => 's@x.test', 'isi' => 'Spam baru', 'status' => Comment::SPAM]);
    $tampil = Comment::query()->create(['article_id' => $a->id, 'nama' => 'T', 'email' => 't@x.test', 'isi' => 'Tampil', 'status' => Comment::TERBIT]);
    $tampil->forceFill(['updated_at' => now()->subDays(90)])->saveQuietly();

    $this->artisan('model:prune', ['--model' => [Comment::class]])->assertSuccessful();

    expect(Comment::query()->orderBy('id')->pluck('isi')->all())->toBe(['Spam baru', 'Tampil']);
});

<?php

use App\News\Artikel\Livewire\ArtikelEditor;
use App\News\Artikel\Livewire\ArtikelTable;
use App\News\Artikel\Models\Article;
use App\News\Artikel\Models\Note;
use App\News\Artikel\Models\OldSlug;
use App\News\Artikel\Notifications\ArtikelDikembalikan;
use App\News\Artikel\Notifications\ArtikelReview;
use App\News\Artikel\Notifications\ArtikelTerbit;
use App\News\Artikel\Redaksi;
use App\News\Taksonomi\Models\Category;
use App\News\Taksonomi\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->rubrik = Category::query()->create(['nama' => 'Nasional', 'slug' => 'nasional']);
});

/** Article written through the editor by $user. */
function tulis($user, array $data = []): Article
{
    test()->actingAs($user);
    Livewire::test(ArtikelEditor::class)->set('data.judul', $data['judul'] ?? 'Banjir Melanda Kota')
        ->set('data.category_id', (string) test()->rubrik->id)->set('data.isi', $data['isi'] ?? '<p>Isi berita.</p>')
        ->call('submit')->assertHasNoErrors();

    return Article::query()->latest('id')->firstOrFail();
}

it('lets a writer draft an article that only they and editors can see', function () {
    $rina = newsUser('penulis');
    $a = tulis($rina, ['isi' => '<p>Isi <script>alert(1)</script>aman.</p>']);

    expect($a->status)->toBe(Article::DRAF)->and($a->author_id)->toBe($rina->id)->and($a->slug)->toBe('banjir-melanda-kota')
        ->and($a->isi)->not->toContain('script')->and($a->revisions()->count())->toBe(1);
    $this->get('/admin/news/artikel/'.$a->id)->assertOk()->assertSee('data-news-kirim', false)->assertDontSee('data-news-terbit', false);

    $this->actingAs($budi = newsUser('penulis'));
    $this->get('/admin/news/artikel/'.$a->id)->assertForbidden();
    Livewire::test(ArtikelTable::class)->assertDontSee('Banjir Melanda Kota');

    $this->actingAs(newsUser('editor'));
    Livewire::test(ArtikelTable::class)->assertSee('Banjir Melanda Kota');
    $this->actingAs(newsUser('iklan'))->get('/admin/news/artikel')->assertForbidden();
});

it('goes to the edit page after the first save and never duplicates the article', function () {
    $this->actingAs(newsUser('editor'));
    $editor = Livewire::test(ArtikelEditor::class)->set('data.judul', 'Satu Saja')->set('data.category_id', (string) $this->rubrik->id)->call('submit');
    $a = Article::query()->sole();
    $editor->assertRedirect(route('dk.news.admin.artikel.edit', $a->id))->call('terbit');
    expect(Article::query()->count())->toBe(1)->and($a->fresh()->status)->toBe(Article::TERBIT);

    // Publishing straight from a new article works too.
    Livewire::test(ArtikelEditor::class)->set('data.judul', 'Langsung Terbit')->set('data.category_id', (string) $this->rubrik->id)->call('terbit');
    expect(Article::query()->where('judul', 'Langsung Terbit')->sole()->status)->toBe(Article::TERBIT);
});

it('runs the review workflow with notes and notifications', function () {
    Notification::fake();
    $rina = newsUser('penulis');
    $editor = newsUser('editor');
    $a = tulis($rina);

    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->call('kirim');
    expect($a->fresh()->status)->toBe(Article::REVIEW);
    Notification::assertSentTo($editor, ArtikelReview::class);
    Notification::assertNotSentTo($rina, ArtikelReview::class);

    $this->actingAs($editor);
    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->call('kembalikan')->assertHasErrors('catatan')
        ->set('catatan', 'Tambahkan konfirmasi dari BPBD.')->call('kembalikan');
    expect($a->fresh()->status)->toBe(Article::DRAF)
        ->and($a->notes()->where('jenis', Note::KEMBALI)->sole()->isi)->toContain('Tambahkan konfirmasi dari BPBD.');
    Notification::assertSentTo($rina, ArtikelDikembalikan::class);

    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->call('terbit');
    $a->refresh();
    expect($a->status)->toBe(Article::TERBIT)->and($a->editor_id)->toBe($editor->id)->and($a->tayang())->toBeTrue()
        ->and(Article::query()->tayang()->count())->toBe(1);
    Notification::assertSentTo($rina, ArtikelTerbit::class, fn (ArtikelTerbit $n) => $n->jadwal === null);

    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->call('arsipkan');
    expect($a->fresh()->status)->toBe(Article::ARSIP)->and(Article::query()->tayang()->count())->toBe(0);
});

it('schedules articles for a future time', function () {
    $editor = newsUser('editor');
    $a = tulis($editor);

    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->set('data.diterbitkan_at', now()->addDay()->format('Y-m-d\TH:i'))->call('terbit');
    $a->refresh();
    expect($a->statusTampil())->toBe(Article::TERJADWAL)->and(Article::query()->tayang()->count())->toBe(0);

    $this->travel(2)->days();
    expect($a->fresh()->statusTampil())->toBe(Article::TERBIT)->and(Article::query()->tayang()->count())->toBe(1);
});

it('keeps writers and contributors out of publishing unless allowed', function () {
    $rina = newsUser('penulis');
    $a = tulis($rina);
    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->call('terbit')->assertForbidden();

    app(Redaksi::class)->terbitkan($a, newsUser('editor'));
    $this->actingAs($rina);
    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->assertSet('readOnly', true)->assertSee('data-news-readonly', false)
        ->set('data.judul', 'Ubah')->call('submit')->assertForbidden();

    // With "writers may publish" on, writers edit and publish their own articles; contributors still cannot.
    settings()->set('berita.redaksi.terbit_sendiri', true);
    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->assertSet('readOnly', false)->set('data.judul', 'Banjir Surut')->call('submit')->assertHasNoErrors();
    expect($a->fresh()->judul)->toBe('Banjir Surut');

    $kontributor = newsUser('kontributor');
    $b = tulis($kontributor, ['judul' => 'Kiriman Warga']);
    Livewire::test(ArtikelEditor::class, ['id' => $b->id])->assertDontSee('data-news-terbit', false)->call('terbit')->assertForbidden();
});

it('remembers old slugs and keeps slugs unique', function () {
    $editor = newsUser('editor');
    $a = tulis($editor);

    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->set('data.slug', 'banjir-kota-2026')->call('submit')->assertHasNoErrors();
    expect($a->fresh()->slug)->toBe('banjir-kota-2026')->and(OldSlug::query()->where('slug', 'banjir-melanda-kota')->where('article_id', $a->id)->exists())->toBeTrue();

    // A new article with the same title does not take the old slug.
    $b = tulis($editor);
    expect($b->slug)->toBe('banjir-melanda-kota-2');
    Livewire::test(ArtikelEditor::class, ['id' => $b->id])->set('data.slug', 'banjir-melanda-kota')->call('submit')->assertHasErrors('data.slug');
});

it('keeps a limited revision history and restores old revisions', function () {
    settings()->set('berita.redaksi.batas_revisi', 3);
    $editor = newsUser('editor');
    $a = tulis($editor, ['judul' => 'Versi 1']);
    foreach (['Versi 2', 'Versi 3', 'Versi 4'] as $judul) {
        Livewire::test(ArtikelEditor::class, ['id' => $a->id])->set('data.judul', $judul)->call('submit');
    }
    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->call('submit'); // unchanged: no new revision
    expect($a->revisions()->count())->toBe(3)->and($a->revisions()->pluck('judul')->all())->toBe(['Versi 4', 'Versi 3', 'Versi 2']);

    $lama = $a->revisions()->where('judul', 'Versi 2')->sole();
    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->call('pulihkan', $lama->id)->assertSet('data.judul', 'Versi 2');
    expect($a->fresh()->judul)->toBe('Versi 2');
});

it('warns when someone else is editing, creates new tags and ignores flags from writers', function () {
    $editor = newsUser('editor');
    $a = tulis($editor);

    $this->actingAs($lain = newsUser('editor'));
    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->assertSee('data-news-terkunci', false)->call('ambilAlih');
    expect($a->fresh()->dikunci_oleh)->toBe($lain->id);
    $this->travel(3)->minutes();
    $this->actingAs($editor);
    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->assertDontSee('data-news-terkunci', false);

    Tag::query()->create(['nama' => 'Cuaca', 'slug' => 'cuaca']);
    $rina = newsUser('penulis');
    $this->actingAs($rina);
    Livewire::test(ArtikelEditor::class)->set('data.judul', 'Hujan Deras')->set('data.category_id', (string) $this->rubrik->id)
        ->set('data.tag_baru', 'cuaca, Banjir Bandang')->set('data.headline', true)->call('submit')->assertHasNoErrors();
    $b = Article::query()->where('judul', 'Hujan Deras')->sole();
    expect($b->tags()->orderBy('nama')->pluck('nama')->all())->toBe(['Banjir Bandang', 'Cuaca'])->and($b->headline)->toBeFalse();
});

it('keeps photo-story pictures on our disk as paths, shows them by URL and deletes them with the article', function () {
    Storage::fake('public');
    Storage::disk('public')->put('berita/artikel/foto-1.jpg', 'x');
    $a = tulis(newsUser('editor'));
    $a->update(['tipe' => Article::FOTO, 'galeri' => [['url' => 'berita/artikel/foto-1.jpg', 'keterangan' => 'Satu']]]);
    $url = Storage::disk('public')->url('berita/artikel/foto-1.jpg');

    Livewire::test(ArtikelEditor::class, ['id' => $a->id])->assertSet('data.galeri.0.url', $url)
        ->set('data.galeri.1', ['url' => 'https://cdn.test/dua.jpg', 'keterangan' => ''])->call('submit')->assertHasNoErrors();
    expect($a->fresh()->galeri)->toBe([['url' => 'berita/artikel/foto-1.jpg', 'keterangan' => 'Satu'], ['url' => 'https://cdn.test/dua.jpg', 'keterangan' => null]]);

    $a->forceDelete();
    Storage::disk('public')->assertMissing('berita/artikel/foto-1.jpg');
});

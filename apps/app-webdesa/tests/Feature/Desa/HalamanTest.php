<?php

use App\Desa\Halaman\Livewire\HalamanForm;
use App\Desa\Halaman\Mail\PesanKontak;
use App\Desa\Halaman\Models\Halaman;
use App\Desa\Kabar\Models\Kabar;
use App\Desa\Kabar\Models\Kategori;
use App\Desa\Potensi\Models\Potensi;
use Digitalku\Modules\Seo\Sitemap\SitemapBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
    Cache::flush();
});

function kabarSeo(string $judul, array $attributes = []): Kabar
{
    return Kabar::query()->create($attributes + [
        'judul' => $judul, 'slug' => Str::slug($judul), 'isi' => '<p>Isi.</p>', 'ringkasan' => 'Ringkasan '.$judul,
        'status' => Kabar::TERBIT, 'diterbitkan_at' => now()->subHour(),
    ]);
}

it('lets operators manage static pages and publishes them in the menu', function () {
    $this->actingAs(desaUser('operator'));
    $this->get('/admin/desa/halaman')->assertOk()->assertSee('data-desa-create', false)->assertSee(helpMark('halaman.help.table'), false);
    Livewire::test(HalamanForm::class)->set('data.judul', 'Kebijakan Privasi')->set('data.isi', '<p>Kami menjaga data warga.</p><script>alert(1)</script>')
        ->call('submit')->assertHasNoErrors();
    Halaman::query()->create(['judul' => 'Draf Rahasia', 'slug' => 'draf-rahasia', 'terbit' => false]);
    Halaman::query()->create(['judul' => 'Tanpa Menu', 'slug' => 'tanpa-menu', 'tampil_menu' => false]);
    expect(Halaman::query()->where('judul', 'Kebijakan Privasi')->value('slug'))->toBe('kebijakan-privasi');

    foreach (['penulis', 'pelayanan'] as $role) {
        $this->actingAs(desaUser($role));
        $this->get('/admin/desa/halaman')->assertForbidden();
    }
    $this->actingAs(desaUser('kepala-desa'));
    $this->get('/admin/desa/halaman')->assertOk()->assertDontSee('data-desa-create', false);

    auth()->logout();
    $this->get('/halaman/kebijakan-privasi')->assertOk()->assertSee('data-halaman', false)->assertSee('Kami menjaga data warga.')
        ->assertDontSee('<script>alert(1)</script>', false)->assertSee('/halaman/kebijakan-privasi', false);
    $this->get('/halaman/draf-rahasia')->assertNotFound();
    $this->get('/')->assertOk()->assertSee('Kebijakan Privasi')->assertDontSee('Tanpa Menu')->assertDontSee('Draf Rahasia')->assertSee('/kontak', false);
});

it('shows the contact page and mails messages to the village office', function () {
    Mail::fake();
    $this->get('/kontak')->assertOk()->assertSee('data-kontak-kosong', false)->assertDontSee('data-form-kontak', false);
    $this->post('/kontak', ['nama' => 'Ani', 'email' => 'ani@x.test', 'subjek' => 'Tanya', 'pesan' => 'Kapan kantor buka?'])->assertSessionHasErrors('pesan');

    settings()->set('general.identity.email', 'kantor@desa.test');
    settings()->set('general.identity.phone', '0251 123456');
    $this->get('/kontak')->assertOk()->assertSee('data-form-kontak', false)->assertSee('0251 123456');
    $this->post('/kontak', ['nama' => 'Ani', 'email' => 'bukan-email', 'subjek' => 'Tanya', 'pesan' => 'x'])->assertSessionHasErrors(['email', 'pesan']);
    $this->from('/kontak')->post('/kontak', ['nama' => 'Ani', 'email' => 'ani@x.test', 'subjek' => 'Tanya', 'pesan' => 'Kapan kantor desa buka?'])
        ->assertRedirect('/kontak')->assertSessionHas('status');
    Mail::assertSent(PesanKontak::class, fn (PesanKontak $m) => $m->hasTo('kantor@desa.test') && $m->hasReplyTo('ani@x.test'));

    $this->post('/kontak', ['nama' => 'Bot', 'email' => 'b@x.test', 'subjek' => 'Spam', 'pesan' => 'Spam spam spam', 'situs_web' => 'x']);
    Mail::assertSentCount(1);
});

it('adds structured data for the village and its news', function () {
    $kategori = Kategori::query()->create(['nama' => 'Pembangunan', 'slug' => 'pembangunan']);
    kabarSeo('Jembatan baru diresmikan', ['kategori_id' => $kategori->id]);

    $this->get('/')->assertOk()->assertSee('"@type":"GovernmentOrganization"', false);
    $this->get('/kabar/jembatan-baru-diresmikan')->assertOk()->assertSee('"@type":"NewsArticle"', false)
        ->assertSee('"headline":"Jembatan baru diresmikan"', false)->assertSee('"@type":"BreadcrumbList"', false)->assertSee('"name":"Pembangunan"', false);
});

it('lists public pages in the sitemap and refreshes it when content changes', function () {
    kabarSeo('Panen raya');
    kabarSeo('Masih draf', ['status' => Kabar::DRAF, 'diterbitkan_at' => null]);
    Halaman::query()->create(['judul' => 'Tentang', 'slug' => 'tentang']);
    Potensi::query()->create(['judul' => 'Curug Sewu', 'slug' => 'curug-sewu', 'aktif' => true]);
    Potensi::query()->create(['judul' => 'Tersembunyi', 'slug' => 'tersembunyi', 'aktif' => false]);

    $urls = collect(app(SitemapBuilder::class)->urls('id'))->pluck('loc')->map(fn ($u) => parse_url($u, PHP_URL_PATH) ?? '/');
    expect($urls)->toContain('/', '/profil', '/statistik', '/kontak', '/kabar/panen-raya', '/halaman/tentang', '/potensi/curug-sewu')
        ->not->toContain('/kabar/masih-draf', '/potensi/tersembunyi');

    kabarSeo('Kabar terbaru');
    expect(collect(app(SitemapBuilder::class)->urls('id'))->pluck('loc')->contains(fn ($u) => str_ends_with($u, '/kabar/kabar-terbaru')))->toBeTrue();
    $this->get('/sitemap.xml')->assertOk();
});

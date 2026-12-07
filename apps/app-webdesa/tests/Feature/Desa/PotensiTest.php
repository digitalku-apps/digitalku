<?php

use App\Desa\Galeri\Livewire\AlbumForm;
use App\Desa\Galeri\Livewire\VideoForm;
use App\Desa\Galeri\Models\Album;
use App\Desa\Galeri\Models\Video;
use App\Desa\Potensi\Livewire\PotensiForm;
use App\Desa\Potensi\Livewire\UmkmForm;
use App\Desa\Potensi\Models\KategoriPotensi;
use App\Desa\Potensi\Models\Potensi;
use App\Desa\Potensi\Models\Produk;
use App\Desa\Potensi\Models\Umkm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
});

it('shows the potential, business and gallery admin pages to the right roles', function () {
    $this->actingAs(desaUser('operator'));
    foreach (['potensi', 'potensi-kategori', 'umkm', 'produk', 'album', 'video'] as $page) {
        $this->get('/admin/desa/'.$page)->assertOk()->assertSee('data-desa-create', false)->assertSee(helpMark($page.'.help.table'), false);
    }
    $this->actingAs(desaUser('kepala-desa'));
    $this->get('/admin/desa/umkm')->assertOk()->assertDontSee('data-desa-create', false);
    $this->actingAs(desaUser('penulis'));
    $this->get('/admin/desa/potensi')->assertForbidden();
    $this->get('/admin/desa/album')->assertForbidden();
});

it('stores gallery photos as paths, shows them as URLs and deletes dropped files', function () {
    Storage::fake('public');
    Storage::disk('public')->put('desa/galeri/a.jpg', 'a');
    Storage::disk('public')->put('desa/galeri/b.jpg', 'b');
    $base = Storage::disk('public')->url('');
    $this->actingAs(desaUser('operator'));

    Livewire::test(PotensiForm::class)->set('data.judul', 'Curug Sewu')
        ->set('data.galeri', [
            ['url' => $base.'desa/galeri/a.jpg', 'keterangan' => 'Air terjun'],
            ['url' => $base.'desa/galeri/b.jpg', 'keterangan' => ''],
            ['url' => 'javascript:alert(1)', 'keterangan' => 'x'],
        ])->call('submit')->assertHasNoErrors();
    $p = Potensi::query()->sole();
    expect($p->slug)->toBe('curug-sewu')
        ->and($p->galeri)->toBe([['url' => 'desa/galeri/a.jpg', 'keterangan' => 'Air terjun'], ['url' => 'desa/galeri/b.jpg', 'keterangan' => null]])
        ->and($p->gambarUrl())->toBe($base.'desa/galeri/a.jpg');

    Livewire::test(PotensiForm::class)->call('open', ['id' => $p->id])->assertSet('data.galeri.0.url', $base.'desa/galeri/a.jpg')
        ->set('data.galeri', [['url' => $base.'desa/galeri/b.jpg', 'keterangan' => null]])->call('submit')->assertHasNoErrors();
    Storage::disk('public')->assertMissing('desa/galeri/a.jpg');
    Storage::disk('public')->assertExists('desa/galeri/b.jpg');

    $p->fresh()->delete();
    Storage::disk('public')->assertMissing('desa/galeri/b.jpg');
});

it('normalises WhatsApp numbers and deletes products with their business', function () {
    Storage::fake('public');
    expect(Umkm::nomorWa('0812-3456-7890'))->toBe('6281234567890')
        ->and(Umkm::nomorWa('+62 812 3456 7890'))->toBe('6281234567890')
        ->and(Umkm::nomorWa('123'))->toBeNull();

    $this->actingAs(desaUser('operator'));
    Livewire::test(UmkmForm::class)->set('data.nama', 'Keripik Bu Sari')->set('data.kategori', 'kuliner')
        ->set('data.whatsapp', '0812-3456-7890')->call('submit')->assertHasNoErrors();
    $u = Umkm::query()->sole();
    $foto = UploadedFile::fake()->image('p.jpg')->store('desa/umkm', 'public');
    $u->produk()->create(['nama' => 'Keripik Singkong', 'harga' => 15000, 'satuan' => 'bungkus', 'foto' => $foto]);

    expect($u->waUrl('Halo'))->toBe('https://wa.me/6281234567890?text=Halo');
    $u->delete();
    expect(Produk::query()->count())->toBe(0);
    Storage::disk('public')->assertMissing($foto);
});

it('accepts only YouTube or Vimeo videos', function () {
    $this->actingAs(desaUser('operator'));
    Livewire::test(VideoForm::class)->set('data.judul', 'Festival Panen')->set('data.url', 'https://example.com/video.mp4')
        ->call('submit')->assertHasErrors('data.url');
    Livewire::test(VideoForm::class)->set('data.judul', 'Festival Panen')->set('data.url', 'https://youtu.be/dQw4w9WgXcQ')
        ->call('submit')->assertHasNoErrors();
    expect(Video::query()->sole()->url)->toBe('https://youtu.be/dQw4w9WgXcQ');
});

it('shows active potential, businesses and albums on the public site', function () {
    $wisata = KategoriPotensi::query()->where('nama', 'Wisata')->sole();
    Potensi::query()->create(['judul' => 'Curug Sewu', 'slug' => 'curug-sewu', 'kategori_id' => $wisata->id, 'isi' => '<p>Air terjun tujuh tingkat.</p><script>x</script>', 'aktif' => true]);
    Potensi::query()->create(['judul' => 'Sawah Organik', 'slug' => 'sawah-organik', 'aktif' => true]);
    Potensi::query()->create(['judul' => 'Kebun Rahasia', 'slug' => 'kebun-rahasia', 'aktif' => false]);
    $u = Umkm::query()->create(['nama' => 'Keripik Bu Sari', 'slug' => 'keripik-bu-sari', 'kategori' => 'kuliner', 'whatsapp' => '081234567890', 'aktif' => true]);
    $u->produk()->create(['nama' => 'Keripik Singkong', 'harga' => 15000, 'satuan' => 'bungkus']);
    Umkm::query()->create(['nama' => 'Batik Tutup', 'slug' => 'batik-tutup', 'kategori' => 'fashion', 'aktif' => false]);
    Album::query()->create(['judul' => 'HUT RI', 'slug' => 'hut-ri', 'foto' => [['url' => 'https://cdn.test/1.jpg', 'keterangan' => 'Lomba']], 'aktif' => true]);
    Album::query()->create(['judul' => 'Album Tersembunyi', 'slug' => 'album-tersembunyi', 'aktif' => false]);
    Video::query()->create(['judul' => 'Festival Panen', 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'aktif' => true]);

    $this->get('/potensi')->assertOk()->assertSee('data-potensi-kategori', false)->assertSee('Curug Sewu')->assertSee('Sawah Organik')->assertDontSee('Kebun Rahasia');
    $this->get('/potensi?kategori=wisata')->assertOk()->assertSee('Curug Sewu')->assertDontSee('Sawah Organik');
    $this->get('/potensi/curug-sewu')->assertOk()->assertSee('data-potensi-detail', false)->assertSee('Air terjun tujuh tingkat.')->assertDontSee('<script>x', false);
    $this->get('/potensi/kebun-rahasia')->assertNotFound();

    $this->get('/umkm')->assertOk()->assertSee('Keripik Bu Sari')->assertDontSee('Batik Tutup');
    $this->get('/umkm?kategori=fashion')->assertOk()->assertDontSee('Keripik Bu Sari');
    $this->get('/umkm/keripik-bu-sari')->assertOk()->assertSee('data-umkm-wa', false)->assertSee('https://wa.me/6281234567890', false)
        ->assertSee('Keripik Singkong')->assertSee('Rp 15.000');
    $this->get('/umkm/batik-tutup')->assertNotFound();

    $this->get('/galeri')->assertOk()->assertSee('HUT RI')->assertDontSee('Album Tersembunyi')->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false);
    $this->get('/galeri/hut-ri')->assertOk()->assertSee('data-album-detail', false)->assertSee('https://cdn.test/1.jpg', false)->assertSee('Lomba');
    $this->get('/galeri/album-tersembunyi')->assertNotFound();
    $this->get('/')->assertOk()->assertSee(route('potensi'), false);
});

it('lets operators build albums from media photos', function () {
    $this->actingAs(desaUser('operator'));
    Livewire::test(AlbumForm::class)->set('data.judul', 'Kerja Bakti')->set('data.foto', [['url' => 'https://cdn.test/kb.jpg', 'keterangan' => 'Gotong royong']])
        ->call('submit')->assertHasNoErrors();
    $a = Album::query()->sole();
    expect($a->slug)->toBe('kerja-bakti')->and($a->foto)->toBe([['url' => 'https://cdn.test/kb.jpg', 'keterangan' => 'Gotong royong']]);
});

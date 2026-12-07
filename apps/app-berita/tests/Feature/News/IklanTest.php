<?php

use App\News\Iklan\Livewire\IklanForm;
use App\News\Iklan\Livewire\IklanTable;
use App\News\Iklan\Models\Ad;
use App\News\Iklan\Penayang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
});

function iklan(array $attributes = []): Ad
{
    return Ad::query()->create($attributes + ['nama' => 'Iklan', 'slot' => 'sidebar', 'tipe' => Ad::GAMBAR, 'gambar' => 'berita/iklan/a.png', 'tautan' => 'https://pengiklan.test/promo', 'prioritas' => 5]);
}

const UA_IKLAN = 'Mozilla/5.0 Firefox/140.0';

it('serves only running ads, counts impressions for people and not for bots', function () {
    artikelTayang('Banjir Jakarta');
    iklan(['nama' => 'Mati', 'aktif' => false]);
    iklan(['nama' => 'Lewat', 'selesai_at' => now()->subDay()]);
    iklan(['nama' => 'Nanti', 'mulai_at' => now()->addDay()]);
    $jalan = iklan(['nama' => 'Jalan']);

    $this->withHeader('User-Agent', UA_IKLAN)->get('/nasional/banjir-jakarta')->assertOk()
        ->assertSee('data-iklan="'.$jalan->id.'"', false)->assertSee('rel="sponsored noopener" target="_blank"', false)
        ->assertSee('/iklan/'.$jalan->id.'/klik', false)->assertDontSee('alt="Mati"', false)->assertDontSee('alt="Nanti"', false);
    $this->withHeader('User-Agent', 'Googlebot/2.1')->get('/nasional/banjir-jakarta')->assertOk();

    expect((int) DB::table('news_ad_stats')->where('ad_id', $jalan->id)->value('tayang'))->toBe(1);
});

it('rotates ads in a slot weighted by priority', function () {
    $berat = iklan(['nama' => 'Berat', 'prioritas' => 10]);
    $ringan = iklan(['nama' => 'Ringan', 'prioritas' => 1]);
    iklan(['nama' => 'Slot lain', 'slot' => 'header', 'prioritas' => 10]);

    $hitung = [$berat->id => 0, $ringan->id => 0];
    for ($i = 0; $i < 300; $i++) {
        $hitung[(new Penayang)->pilih('sidebar')->id]++;
    }

    expect($hitung[$berat->id])->toBeGreaterThan($hitung[$ringan->id] * 3)->and($hitung[$ringan->id])->toBeGreaterThan(0)
        ->and(array_sum($hitung))->toBe(300);
});

it('counts clicks and redirects to the advertiser, never for ads that are not running', function () {
    $a = iklan();
    $this->withHeader('User-Agent', UA_IKLAN)->get('/iklan/'.$a->id.'/klik')->assertRedirect('https://pengiklan.test/promo');
    expect((int) DB::table('news_ad_stats')->where('ad_id', $a->id)->value('klik'))->toBe(1);

    $a->update(['aktif' => false]);
    $this->get('/iklan/'.$a->id.'/klik')->assertNotFound();
    $kode = iklan(['tipe' => Ad::KODE, 'kode' => '<div>x</div>']);
    $this->get('/iklan/'.$kode->id.'/klik')->assertNotFound();
});

it('puts the in-article ad after paragraph N, only in articles long enough', function () {
    iklan(['nama' => 'Dalam', 'slot' => 'dalam_artikel']);
    artikelTayang('Panjang', null, ['isi' => '<p>Satu</p><p>Dua</p><p>Tiga</p><p>Empat</p>']);
    artikelTayang('Pendek', null, ['isi' => '<p>Satu</p><p>Dua</p>']);
    settings()->set('berita.iklan.paragraf', 2);

    $this->get('/nasional/panjang')->assertSee('<p>Dua</p><div class="dk-iklan dk-iklan-dalam_artikel"', false);
    $this->app->forgetScopedInstances();
    $this->get('/nasional/pendek')->assertDontSee('dk-iklan-dalam_artikel', false);
});

it('keeps raw code ads to super-admins and renders them as given', function () {
    $kode = iklan(['nama' => 'Jaringan', 'slot' => 'header', 'tipe' => Ad::KODE, 'kode' => '<script data-jaringan>var a=1;</script>', 'gambar' => null]);

    $this->actingAs($pengiklan = newsUser('iklan'));
    $this->get(route('dk.news.admin.iklan'))->assertOk();
    Livewire::test(IklanForm::class)->set('data.nama', 'Coba')->set('data.slot', 'header')->set('data.tipe', Ad::KODE)
        ->set('data.kode', '<script>alert(1)</script>')->call('submit')->assertHasErrors('data.tipe');
    Livewire::test(IklanForm::class)->call('open', ['id' => $kode->id])->assertForbidden();
    Livewire::test(IklanTable::class)->call('runAction', 'delete', $kode->id)->assertForbidden();
    expect(Ad::query()->count())->toBe(1);

    $this->actingAs(newsUser('super-admin'));
    Livewire::test(IklanForm::class)->set('data.nama', 'Jaringan 2')->set('data.slot', 'sidebar')->set('data.tipe', Ad::KODE)
        ->set('data.kode', '<ins data-iklan-jaringan></ins>')->call('submit')->assertHasNoErrors();
    expect(Ad::query()->where('nama', 'Jaringan 2')->value('kode'))->toBe('<ins data-iklan-jaringan></ins>');

    auth()->logout();
    $this->get('/')->assertSee('<script data-jaringan>var a=1;</script>', false);
    expect($pengiklan->can('news.iklan.update'))->toBeTrue()->and($pengiklan->can('news.artikel.view'))->toBeFalse();
});

it('shows the sticky ad with a close button while keeping the footer credit reachable', function () {
    iklan(['nama' => 'Melekat', 'slot' => 'sticky_bawah']);
    $this->get('/')->assertOk()->assertSee('data-sticky-iklan', false)->assertSee('data-sticky-spacer', false)->assertSee('data-dk-credit', false);
});

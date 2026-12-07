<?php

use App\Desa\Pemerintahan\Livewire\LembagaForm;
use App\Desa\Pemerintahan\Livewire\LembagaTable;
use App\Desa\Pemerintahan\Livewire\PengurusForm;
use App\Desa\Pemerintahan\Livewire\PerangkatForm;
use App\Desa\Pemerintahan\Models\Lembaga;
use App\Desa\Pemerintahan\Models\Pengurus;
use App\Desa\Pemerintahan\Models\Perangkat;
use App\Desa\Profil\Livewire\ProfilForm;
use App\Desa\Profil\Livewire\WilayahForm;
use App\Desa\Profil\Livewire\WilayahTable;
use App\Desa\Profil\Models\Profil;
use App\Desa\Profil\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
});

it('shows the profile pages to the right roles', function () {
    $this->actingAs(desaUser('operator'));
    foreach (['wilayah', 'perangkat', 'lembaga', 'pengurus'] as $page) {
        $this->get('/admin/desa/'.$page)->assertOk()->assertSee('data-desa-create', false)->assertSee(helpMark($page.'.help.table'), false);
    }
    $this->get('/admin/desa/profil')->assertOk()->assertSee('data-desa-profil', false)->assertSee(helpMark('profil.help.form'), false);

    $this->actingAs(desaUser('kepala-desa'));
    $this->get('/admin/desa/perangkat')->assertOk()->assertDontSee('data-desa-create', false);
    $this->get('/admin/desa/profil')->assertForbidden();

    $this->actingAs(desaUser('penulis'));
    $this->get('/admin/desa/wilayah')->assertForbidden();
    $this->get('/admin/desa/lembaga')->assertForbidden();
});

it('builds the hamlet → RW → RT tree and keeps it consistent', function () {
    $this->actingAs(desaUser('operator'));

    Livewire::test(WilayahForm::class)->set('data.tingkat', 'dusun')->set('data.nama', 'Krajan')->set('data.ketua', 'Pak Darto')->call('submit')->assertHasNoErrors();
    $dusun = Wilayah::query()->sole();
    Livewire::test(WilayahForm::class)->set('data.tingkat', 'rw')->set('data.nama', '01')->call('submit')->assertHasErrors('data.parent_id');
    Livewire::test(WilayahForm::class)->set('data.tingkat', 'rw')->set('data.nama', '01')->set('data.parent_id', $dusun->id)->call('submit')->assertHasNoErrors();
    $rw = Wilayah::query()->where('tingkat', 'rw')->sole();
    // An RT must sit in an RW, not directly in a hamlet.
    Livewire::test(WilayahForm::class)->set('data.tingkat', 'rt')->set('data.nama', '02')->set('data.parent_id', $dusun->id)->call('submit')->assertHasErrors('data.parent_id');
    Livewire::test(WilayahForm::class)->set('data.tingkat', 'rt')->set('data.nama', '02')->set('data.parent_id', $rw->id)->call('submit')->assertHasNoErrors();
    $rt = Wilayah::query()->where('tingkat', 'rt')->sole();
    expect($rt->path())->toBe(__('desa::desa.wilayah.tingkat_dusun').' Krajan › RW 01 › RT 02');

    // A hamlet given a parent is stored without one; an area with sub-areas keeps its level and cannot be deleted.
    Livewire::test(WilayahForm::class)->call('open', ['id' => $dusun->id])->set('data.tingkat', 'rw')->set('data.parent_id', $dusun->id)->call('submit')->assertHasErrors();
    Livewire::test(WilayahTable::class)->call('runAction', 'delete', $dusun->id);
    expect(Wilayah::query()->count())->toBe(3);
    Livewire::test(WilayahTable::class)->call('runAction', 'delete', $rt->id);
    expect(Wilayah::query()->count())->toBe(2);
});

it('keeps exactly one village head', function () {
    $this->actingAs(desaUser('operator'));
    Livewire::test(PerangkatForm::class)->set('data.nama', 'H. Sutarno')->set('data.jabatan', 'Kepala Desa')->set('data.kepala_desa', true)->call('submit')->assertHasNoErrors();
    Livewire::test(PerangkatForm::class)->set('data.nama', 'Siti Aminah')->set('data.jabatan', 'Sekretaris Desa')
        ->set('data.mulai_jabatan', '2024-01-02')->set('data.selesai_jabatan', '2023-01-01')->call('submit')->assertHasErrors('data.selesai_jabatan');
    Livewire::test(PerangkatForm::class)->set('data.nama', 'Budi Santoso')->set('data.jabatan', 'Kepala Desa')->set('data.kepala_desa', true)->call('submit')->assertHasNoErrors();

    expect(Perangkat::query()->where('kepala_desa', true)->pluck('nama')->all())->toBe(['Budi Santoso'])
        ->and(Perangkat::kepalaDesa()?->nama)->toBe('Budi Santoso');
});

it('saves the profile texts sanitized and only accepts known map embeds', function () {
    $this->actingAs(desaUser('operator'));
    Livewire::test(ProfilForm::class)->set('data.sejarah', '<p>Berdiri 1901.</p><script>alert(1)</script>')
        ->set('data.peta_url', 'https://evil.test/maps/embed?x')->call('submit')->assertHasErrors('data.peta_url');
    Livewire::test(ProfilForm::class)->set('data.sejarah', '<p>Berdiri 1901.</p><script>alert(1)</script>')
        ->set('data.peta_url', 'https://www.google.com/maps/embed?pb=abc')->set('data.luas_wilayah', 512.5)->call('submit')->assertHasNoErrors();
    Livewire::test(ProfilForm::class)->set('data.visi', '<p>Desa mandiri.</p>')->call('submit')->assertHasNoErrors();

    $p = Profil::query()->sole();
    expect($p->sejarah)->toContain('Berdiri 1901')->not->toContain('<script')
        ->and($p->visi)->toContain('Desa mandiri')->and($p->luas_wilayah)->toBe(512.5);
    expect(Profil::petaAman('https://www.openstreetmap.org/export/embed.html?bbox=1'))->toBeTrue()
        ->and(Profil::petaAman('http://www.google.com/maps/embed?pb=1'))->toBeFalse();
});

it('manages institutions with their board, slugs and pictures', function () {
    Storage::fake('public');
    $this->actingAs(desaUser('operator'));
    Livewire::test(LembagaForm::class)->set('data.nama', 'Badan Permusyawaratan Desa')->set('data.singkatan', 'BPD')
        ->set('data.logo', UploadedFile::fake()->image('bpd.png'))->call('submit')->assertHasNoErrors();
    $bpd = Lembaga::query()->sole();
    expect($bpd->slug)->toBe('bpd');
    Storage::disk('public')->assertExists($bpd->logo);

    Livewire::test(PengurusForm::class)->set('data.lembaga_id', $bpd->id)->set('data.nama', 'Pak Karim')->set('data.jabatan', 'Ketua')
        ->set('data.foto', UploadedFile::fake()->image('karim.jpg'))->call('submit')->assertHasNoErrors();
    $foto = Pengurus::query()->sole()->foto;

    Livewire::test(LembagaTable::class)->call('runAction', 'delete', $bpd->id);
    expect(Lembaga::query()->count())->toBe(0)->and(Pengurus::query()->count())->toBe(0);
    Storage::disk('public')->assertMissing($bpd->logo);
    Storage::disk('public')->assertMissing($foto);
});

it('shows the profile, government and institution pages publicly', function () {
    settings()->setMany(['desa.profil.kecamatan' => 'Cileunyi', 'desa.profil.kabupaten' => 'Kabupaten Bandung']);
    Profil::query()->create(['sejarah' => '<p>Berdiri tahun 1901.</p>', 'visi' => '<p>Desa mandiri.</p>', 'sambutan' => '<p>Selamat datang.</p>', 'batas_utara' => 'Desa Cibiru', 'peta_url' => 'https://evil.test/x']);
    $dusun = Wilayah::query()->create(['tingkat' => 'dusun', 'nama' => 'Krajan']);
    $rw = Wilayah::query()->create(['tingkat' => 'rw', 'nama' => '01', 'parent_id' => $dusun->id]);
    Wilayah::query()->create(['tingkat' => 'rt', 'nama' => '01', 'parent_id' => $rw->id]);
    Perangkat::query()->create(['nama' => 'H. Sutarno', 'jabatan' => 'Kepala Desa', 'kepala_desa' => true]);
    Perangkat::query()->create(['nama' => 'Mantan Kaur', 'jabatan' => 'Kaur', 'aktif' => false]);
    $l = Lembaga::query()->create(['nama' => 'Pemberdayaan Kesejahteraan Keluarga', 'singkatan' => 'PKK', 'slug' => 'pkk', 'deskripsi' => '<p>Penggerak PKK.</p>']);
    $l->pengurus()->create(['nama' => 'Ibu Ani', 'jabatan' => 'Ketua']);
    Lembaga::query()->create(['nama' => 'Lembaga Lama', 'slug' => 'lama', 'aktif' => false]);

    $this->get('/profil')->assertOk()->assertSee('Berdiri tahun 1901.')->assertSee('Desa Cibiru')->assertSee('data-profil-wilayah', false)
        ->assertSee('Kecamatan Cileunyi, Kabupaten Bandung')->assertDontSee('data-profil-peta', false)->assertSee('Powered by');
    $this->get('/pemerintahan')->assertOk()->assertSee('H. Sutarno')->assertSee('Selamat datang.')->assertDontSee('Mantan Kaur');
    $this->get('/lembaga')->assertOk()->assertSee('/lembaga/pkk', false)->assertDontSee('Lembaga Lama');
    $this->get('/lembaga/pkk')->assertOk()->assertSee('Penggerak PKK.')->assertSee('Ibu Ani');
    $this->get('/lembaga/lama')->assertNotFound();
    $this->get('/en/pemerintahan')->assertOk()->assertSee('Government');
});

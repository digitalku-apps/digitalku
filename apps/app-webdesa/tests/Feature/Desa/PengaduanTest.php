<?php

use App\Desa\Pengaduan\Livewire\PengaduanProses;
use App\Desa\Pengaduan\Livewire\PengaduanTable;
use App\Desa\Pengaduan\Models\Pengaduan;
use App\Desa\Pengaduan\Notifications\PengaduanMasuk;
use App\Desa\Pengaduan\Notifications\PengaduanWarga;
use Digitalku\Core\Audit\AuditEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->forgetScopedInstances();
    Storage::fake('local');
    Cache::flush();
});

function aduan(array $attributes = []): Pengaduan
{
    return Pengaduan::query()->create($attributes + [
        'nama' => 'Budi Santoso', 'telepon' => '081234567890', 'email' => 'budi@x.test', 'kategori' => 'infrastruktur',
        'judul' => 'Jalan berlubang di RT 02', 'isi' => 'Jalan depan balai dusun berlubang besar.', 'publik' => true,
    ]);
}

it('takes a complaint with photos and a ticket code and tells staff once', function () {
    Notification::fake();
    desaUser('pelayanan');

    $this->get('/pengaduan')->assertOk()->assertSee('data-pengaduan-buat', false);
    $this->get('/pengaduan/buat')->assertOk()->assertSee('data-form-pengaduan', false);
    $this->post('/pengaduan/buat', ['nama' => 'Budi', 'kategori' => 'infrastruktur', 'judul' => 'Jalan rusak', 'isi' => 'Jalan rusak parah sekali.'])
        ->assertSessionHasErrors(['telepon', 'email']);
    $this->post('/pengaduan/buat', ['nama' => 'Budi', 'telepon' => '0812', 'kategori' => 'politik', 'judul' => 'Jalan rusak', 'isi' => 'x'])
        ->assertSessionHasErrors(['telepon', 'kategori', 'isi']);
    $this->post('/pengaduan/buat', [
        'nama' => 'Budi Santoso', 'email' => 'budi@x.test', 'kategori' => 'infrastruktur', 'judul' => 'Jalan rusak',
        'isi' => '<script>alert(1)</script> Jalan rusak parah.', 'publik' => '1',
        'foto' => [UploadedFile::fake()->image('jalan.jpg')],
    ])->assertRedirect('/pengaduan/terkirim');
    $this->post('/pengaduan/buat', ['nama' => 'Ani', 'telepon' => '081234567890', 'kategori' => 'sosial', 'judul' => 'Bantuan sosial', 'isi' => 'Pembagian bantuan belum merata.']);

    $p = Pengaduan::query()->orderBy('id')->first();
    expect(Pengaduan::query()->count())->toBe(2)->and($p->status)->toBe('baru')->and($p->publik)->toBeTrue()->and($p->foto)->toHaveCount(1);
    Storage::disk('local')->assertExists($p->foto[0]);
    $this->get('/pengaduan/terkirim')->assertOk();
    Notification::assertSentTimes(PengaduanMasuk::class, 1);

    // A filled honeypot is dropped silently.
    $this->post('/pengaduan/buat', ['nama' => 'Bot', 'email' => 'b@x.test', 'kategori' => 'sosial', 'judul' => 'Spam spam', 'isi' => 'Spam spam spam.', 'situs_web' => 'x']);
    expect(Pengaduan::query()->count())->toBe(2);

    // Status by ticket code: text and status, never the name or contact; HTML stays plain text.
    $this->get('/pengaduan/status?kode='.$p->kode)->assertOk()->assertSee('data-status-pengaduan="baru"', false)
        ->assertSee('Jalan rusak')->assertDontSee('Budi')->assertDontSee('budi@x.test')->assertDontSee('<script>alert(1)</script>', false);
    $this->get('/pengaduan/status?kode=ZZZZZZZZZZ')->assertOk()->assertSee('data-status-kosong', false);

    // The contact never reaches the audit log.
    expect(AuditEntry::query()->where('subject_type', Pengaduan::class)->get()->pluck('properties')->toJson())->not->toContain('budi@x.test');
});

it('lets service staff respond and e-mails the reporter', function () {
    Notification::fake();
    $p = aduan();
    $this->actingAs(desaUser('pelayanan'));
    $this->get('/admin/desa/pengaduan')->assertOk()->assertSee('data-pengaduan-ringkasan', false)->assertSee(helpMark('pengaduan.help.table'), false);
    Livewire::test(PengaduanTable::class)->assertSee('Jalan berlubang di RT 02');

    Livewire::test(PengaduanProses::class)->call('open', ['id' => $p->id])->assertSee('081234567890')
        ->set('status', 'selesai')->call('simpan')->assertHasErrors('tanggapan')
        ->set('tanggapan', 'Sudah ditambal minggu ini.')->call('simpan')->assertHasNoErrors()->assertDispatched('dk-form-saved');
    $p->refresh();
    expect($p->status)->toBe('selesai')->and($p->ditanggapi_at)->not->toBeNull()->and($p->petugas_id)->not->toBeNull();
    Notification::assertSentOnDemand(PengaduanWarga::class, fn ($n, $c, AnonymousNotifiable $to) => $to->routes['mail'] === 'budi@x.test');

    // Saving again without changing the response sends nothing new.
    Livewire::test(PengaduanProses::class)->call('open', ['id' => $p->id])->set('publik', false)->call('simpan');
    Notification::assertSentOnDemandTimes(PengaduanWarga::class, 1);
    expect($p->fresh()->publik)->toBeFalse();

    $this->get('/pengaduan/status?kode='.$p->kode)->assertSee('Sudah ditambal minggu ini.');
});

it('limits complaints to the right roles', function () {
    $p = aduan(['foto' => [UploadedFile::fake()->image('a.jpg')->store('desa/pengaduan', 'local')]]);

    $this->actingAs(desaUser('kepala-desa'));
    $this->get('/admin/desa/pengaduan')->assertOk();
    $this->get('/admin/desa/pengaduan/'.$p->id.'/foto/0')->assertOk();
    Livewire::test(PengaduanProses::class)->call('open', ['id' => $p->id])->assertDontSee('data-pengaduan-simpan', false)->call('simpan')->assertForbidden();
    Livewire::test(PengaduanTable::class)->call('runExport', 'csv')->assertForbidden();

    foreach (['operator', 'penulis'] as $role) {
        $this->actingAs(desaUser($role));
        $this->get('/admin/desa/pengaduan')->assertForbidden();
        $this->get('/admin/desa/pengaduan/'.$p->id.'/foto/0')->assertForbidden();
    }
    auth()->logout();
    $this->get('/admin/desa/pengaduan/'.$p->id.'/foto/0')->assertRedirect();

    // Deleting a complaint removes its photos.
    $foto = $p->foto[0];
    $this->actingAs(desaUser('sekretaris'));
    Livewire::test(PengaduanTable::class)->call('runAction', 'delete', $p->id);
    expect(Pengaduan::query()->count())->toBe(0);
    Storage::disk('local')->assertMissing($foto);
});

it('lists only shared, handled complaints with masked names', function () {
    aduan(['status' => 'diproses', 'tanggapan' => 'Segera ditangani.']);
    aduan(['judul' => 'Belum ditangani', 'status' => 'baru']);
    aduan(['judul' => 'Rahasia pelapor', 'status' => 'selesai', 'publik' => false]);
    aduan(['judul' => 'Ditolak saja', 'status' => 'ditolak']);

    $this->get('/pengaduan')->assertOk()->assertSee('data-pengaduan-daftar', false)->assertSee('Jalan berlubang di RT 02')
        ->assertSee('Budi S******')->assertSee('Segera ditangani.')->assertDontSee('Santoso')->assertDontSee('081234567890')->assertDontSee('budi@x.test')
        ->assertDontSee('Belum ditangani')->assertDontSee('Rahasia pelapor')->assertDontSee('Ditolak saja');

    settings()->set('desa.pengaduan.tampil_publik', false);
    $this->get('/pengaduan')->assertOk()->assertDontSee('data-pengaduan-daftar', false);
    $this->get('/pengaduan/buat')->assertDontSee('name="publik"', false);

    settings()->set('desa.pengaduan.aktif', false);
    $this->get('/pengaduan')->assertSee('data-pengaduan-tutup', false);
    $this->get('/pengaduan/buat')->assertRedirect('/pengaduan');
    $this->post('/pengaduan/buat', ['nama' => 'X'])->assertNotFound();
});

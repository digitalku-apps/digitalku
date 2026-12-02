<?php

use App\Models\User;
use App\Siakad\Akademik\Models\Kurikulum;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Keuangan\Models\Pembayaran;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Livewire\DosenForm;
use App\Siakad\Orang\Livewire\DosenTable;
use App\Siakad\Orang\Livewire\MahasiswaForm;
use App\Siakad\Orang\Livewire\MahasiswaStatusForm;
use App\Siakad\Orang\Livewire\MahasiswaTable;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Support\ValidPattern;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('creates a lecturer with a sign-in account that must change its password', function () {
    $baak = siakadUser('baak');
    $prodi = prodi('55201');

    $this->actingAs($baak)->get(route('dk.siakad.admin.dosen'))->assertOk()->assertSee(__('siakad::siakad.dosen.create'));

    Livewire::actingAs($baak)->test(DosenForm::class)
        ->set('data.nama', 'Budi Santoso')->set('data.prodi_id', (string) $prodi->id)->call('submit')
        ->assertHasErrors('data.nidn');

    Livewire::actingAs($baak)->test(DosenForm::class)
        ->set('data.nama', 'Budi Santoso')->set('data.gelar_belakang', 'M.Kom.')->set('data.nidn', '0412345601')
        ->set('data.prodi_id', (string) $prodi->id)->set('data.email', 'budi@kampus.test')
        ->call('submit')->assertHasNoErrors()->assertDispatched('siakad-credentials');

    $dosen = Dosen::query()->sole();
    $user = $dosen->user;
    expect($user)->not->toBeNull()
        ->and($user->username)->toBe('0412345601')
        ->and($user->password_change_required)->toBeTrue()
        ->and($user->hasRole('dosen'))->toBeTrue()
        ->and(app(DataScopes::class)->assignments($user)['dosen'])->toHaveKey('self');

    // Editing does not create a second account or show a password again.
    Livewire::actingAs($baak)->test(DosenForm::class)->call('open', ['id' => $dosen->id])
        ->set('data.nama', 'Budi S.')->call('submit')->assertHasNoErrors()->assertNotDispatched('siakad-credentials');
    expect(User::query()->where('username', '0412345601')->count())->toBe(1)
        ->and($user->fresh()->name)->toBe('Budi S., M.Kom.');

    // First sign-in is sent to the password change page.
    $this->actingAs($user->fresh())->get(route('dk.admin.dashboard'))->assertRedirect(route('dk.password.change'));
});

it('rejects a username already used by another account', function () {
    $baak = siakadUser('baak');
    User::create(['name' => 'X', 'username' => '0499', 'email' => 'x@x.test', 'password' => 'Secret123']);

    Livewire::actingAs($baak)->test(DosenForm::class)
        ->set('data.nama', 'Dup')->set('data.nidn', '0499')->call('submit')->assertHasErrors('data.nidn');
    expect(Dosen::query()->count())->toBe(0);
});

it('creates students with NIM as username and validates the NIM pattern and curriculum', function () {
    $baak = siakadUser('baak');
    $prodi = prodi('55201');
    $other = prodi('55202');
    $kurikulum = Kurikulum::create(['prodi_id' => $prodi->id, 'nama' => 'Kurikulum 2025', 'tahun_mulai' => 2025]);
    $foreign = Kurikulum::create(['prodi_id' => $other->id, 'nama' => 'Kurikulum lain', 'tahun_mulai' => 2025]);
    settings()->set('akademik.mahasiswa.nim_pattern', '[0-9]{10}');

    $form = fn () => Livewire::actingAs($baak)->test(MahasiswaForm::class)
        ->set('data.nama', 'Siti Aminah')->set('data.prodi_id', (string) $prodi->id)->set('data.angkatan', 2025);

    $form()->set('data.nim', 'ABC')->call('submit')->assertHasErrors('data.nim');
    $form()->set('data.nim', '2025000001')->set('data.kurikulum_id', (string) $foreign->id)->call('submit')->assertHasErrors('data.kurikulum_id');

    $form()->set('data.nim', '2025000001')->set('data.kurikulum_id', (string) $kurikulum->id)->set('data.nik', '3201234567890001')
        ->call('submit')->assertHasNoErrors()->assertDispatched('siakad-credentials');

    $mhs = Mahasiswa::query()->sole();
    expect($mhs->status)->toBe('aktif')
        ->and($mhs->user?->username)->toBe('2025000001')
        ->and($mhs->user?->is_active)->toBeTrue()
        ->and($mhs->user?->hasRole('mahasiswa'))->toBeTrue();

    // Linked records cannot be deleted.
    expect($kurikulum->deletionBlocker())->not->toBeNull()
        ->and($prodi->deletionBlocker())->not->toBeNull();
});

it('records status history and deactivates the account when a student leaves', function () {
    $baak = siakadUser('baak');
    $prodi = prodi('55201');
    Livewire::actingAs($baak)->test(MahasiswaForm::class)
        ->set('data.nim', '2025000002')->set('data.nama', 'Andi')->set('data.prodi_id', (string) $prodi->id)->set('data.angkatan', 2025)
        ->call('submit')->assertHasNoErrors();
    $mhs = Mahasiswa::query()->sole();

    Livewire::actingAs($baak)->test(MahasiswaStatusForm::class)->call('open', ['id' => $mhs->id])
        ->set('data.status', 'mengundurkan_diri')->set('data.keterangan', 'SK 12/2026')->call('submit')->assertHasNoErrors();

    $mhs->refresh();
    expect($mhs->status)->toBe('mengundurkan_diri')
        ->and($mhs->user?->is_active)->toBeFalse()
        ->and($mhs->riwayatStatus()->sole()->only(['dari', 'ke', 'keterangan']))->toBe(['dari' => 'aktif', 'ke' => 'mengundurkan_diri', 'keterangan' => 'SK 12/2026']);
});

it('resets passwords and releases the account on delete', function () {
    $baak = siakadUser('baak');
    $prodi = prodi('55201');
    Livewire::actingAs($baak)->test(MahasiswaForm::class)
        ->set('data.nim', '2025000003')->set('data.nama', 'Rina')->set('data.prodi_id', (string) $prodi->id)->set('data.angkatan', 2025)
        ->call('submit');
    $mhs = Mahasiswa::query()->sole();
    $mhs->user->forceFill(['password_change_required' => false])->save();

    Livewire::actingAs($baak)->test(MahasiswaTable::class)->call('runAction', 'reset_password', $mhs->id)->assertDispatched('siakad-credentials');
    expect($mhs->user->fresh()->password_change_required)->toBeTrue();

    $userId = $mhs->user_id;
    Livewire::actingAs($baak)->test(MahasiswaTable::class)->call('runAction', 'delete', $mhs->id);
    expect(Mahasiswa::query()->count())->toBe(0)->and(User::query()->find($userId))->toBeNull();
});

it('blocks deleting a lecturer who is still an academic advisor', function () {
    $baak = siakadUser('baak');
    $prodi = prodi('55201');
    $dosen = Dosen::create(['nama' => 'Wali', 'nidn' => '0401', 'prodi_id' => $prodi->id]);
    mahasiswa('2025000004', $prodi->id, ['dosen_wali_id' => $dosen->id]);

    Livewire::actingAs($baak)->test(DosenTable::class)->call('runAction', 'delete', $dosen->id);
    expect(Dosen::query()->count())->toBe(1);
});

it('limits kaprodi to students of their program; intake semester blocks deletion', function () {
    $a = prodi('55201');
    $b = prodi('55202');
    $semester = Semester::create(['kode' => '20251', 'tahun' => 2025, 'jenis' => 1]);
    mahasiswa('2025000010', $a->id, ['semester_masuk_id' => $semester->id]);
    mahasiswa('2025000011', $b->id);
    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$a->id]]);

    $this->actingAs($kaprodi);
    expect(Mahasiswa::query()->pluck('nim')->all())->toBe(['2025000010'])
        ->and($kaprodi->can('siakad.mahasiswa.update'))->toBeTrue()
        ->and($kaprodi->can('siakad.mahasiswa.create'))->toBeFalse()
        ->and($kaprodi->can('siakad.dosen.view'))->toBeTrue()
        ->and($semester->deletionBlocker())->not->toBeNull();
});

it('validates the NIM pattern setting', function () {
    $rule = [new ValidPattern];
    expect(validator(['v' => '[0-9'], ['v' => $rule])->fails())->toBeTrue()
        ->and(validator(['v' => '20[0-9]{2}/[0-9]{4}'], ['v' => $rule])->passes())->toBeTrue();
});

it('keeps dates and saves the Feeder address / graduation fields when a student is edited', function () {
    $prodi = prodi('55201');
    $m = mahasiswa('2025000009', $prodi->id, ['tanggal_lahir' => '2007-03-04', 'tanggal_sk_yudisium' => '2029-07-30']);
    Livewire::actingAs(siakadUser('baak'))->test(MahasiswaForm::class)->call('open', ['id' => $m->id])
        ->assertSet('data.tanggal_lahir', '2007-03-04')->assertSet('data.tanggal_sk_yudisium', '2029-07-30')
        ->set('data.kelurahan', 'Dago')->set('data.id_wilayah', '026001')->set('data.nomor_sk_yudisium', 'SK/1')
        ->call('submit')->assertHasNoErrors();
    expect($m->fresh()->only('kelurahan', 'id_wilayah', 'nomor_sk_yudisium'))->toBe(['kelurahan' => 'Dago', 'id_wilayah' => '026001', 'nomor_sk_yudisium' => 'SK/1'])
        ->and($m->fresh()->tanggal_lahir->format('Y-m-d'))->toBe('2007-03-04');
});

it('gives a student account created later the KRS and bills that already existed', function () {
    $prodi = prodi('55201');
    $s = semester();
    $m = mahasiswa('2025000010', $prodi->id);
    $krs = Krs::withoutDataScope()->create(['mahasiswa_id' => $m->id, 'semester_id' => $s->id, 'prodi_id' => $prodi->id, 'status' => Krs::DRAF, 'batas_sks' => 24]);
    $t = Tagihan::withoutDataScope()->create(['mahasiswa_id' => $m->id, 'prodi_id' => $prodi->id, 'jenis' => 'ukt', 'subtotal' => 100, 'total' => 100]);
    $p = Pembayaran::withoutDataScope()->create(['tagihan_id' => $t->id, 'prodi_id' => $prodi->id, 'jumlah' => 100, 'metode' => 'tunai', 'tanggal' => now(), 'status' => 'menunggu']);
    Livewire::actingAs(siakadUser('baak'))->test(MahasiswaForm::class)->call('open', ['id' => $m->id])->call('submit')->assertHasNoErrors(); // creates the account
    $userId = $m->fresh()->user_id;
    expect($userId)->not->toBeNull()->and([$krs->fresh()->user_id, $t->fresh()->user_id, $p->fresh()->user_id])->toBe([$userId, $userId, $userId]);
});

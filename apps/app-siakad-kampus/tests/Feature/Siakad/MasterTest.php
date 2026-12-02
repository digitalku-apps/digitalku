<?php

use App\Models\User;
use App\Siakad\Akademik\Livewire\FakultasForm;
use App\Siakad\Akademik\Livewire\FakultasTable;
use App\Siakad\Akademik\Livewire\KurikulumForm;
use App\Siakad\Akademik\Livewire\KurikulumIsi;
use App\Siakad\Akademik\Livewire\MataKuliahForm;
use App\Siakad\Akademik\Livewire\MataKuliahTable;
use App\Siakad\Akademik\Livewire\ProdiForm;
use App\Siakad\Akademik\Livewire\ProdiTable;
use App\Siakad\Akademik\Livewire\SemesterForm;
use App\Siakad\Akademik\Livewire\SemesterTable;
use App\Siakad\Akademik\Models\Fakultas;
use App\Siakad\Akademik\Models\Kurikulum;
use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function siakadUser(string $role, array $attributes = []): User
{
    static $n = 0;
    $n++;
    app(PermissionRegistry::class)->sync();
    $user = User::create($attributes + ['name' => ucfirst($role).' '.$n, 'username' => $role.$n, 'email' => "{$role}{$n}@x.test", 'password' => 'Secret123']);
    $user->assignRole($role);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    return $user;
}

function prodi(string $kode, ?Fakultas $fakultas = null): Prodi
{
    $fakultas ??= Fakultas::create(['kode' => 'F'.$kode, 'nama' => ['id' => 'Fakultas '.$kode]]);

    return Prodi::create(['fakultas_id' => $fakultas->id, 'kode' => $kode, 'nama' => ['id' => 'Prodi '.$kode, 'en' => 'Program '.$kode], 'jenjang' => 'S1']);
}

it('registers Siakad roles, permissions and scope types', function () {
    app(PermissionRegistry::class)->sync();
    $registry = app(PermissionRegistry::class);

    expect(array_keys($registry->roles()))->toContain('baak', 'kaprodi', 'dosen', 'mahasiswa', 'keuangan')
        ->and($registry->names())->toContain('siakad.prodi.view', 'siakad.semester.update')
        ->and($registry->defaultsFor('kaprodi', $registry->names()))->toContain('siakad.prodi.update')->not->toContain('siakad.prodi.create', 'siakad.ruang.view');
});

it('lets BAAK manage faculties and programs, with translated names', function () {
    $baak = siakadUser('baak');

    $this->actingAs($baak)->get(route('dk.siakad.admin.fakultas'))->assertOk()->assertSee(__('siakad::siakad.fakultas.create'));

    Livewire::actingAs($baak)->test(FakultasForm::class)
        ->set('data.kode', 'FT')->set('data.nama', ['id' => 'Fakultas Teknik', 'en' => 'Faculty of Engineering'])->set('data.singkatan', 'FT')
        ->call('submit')->assertHasNoErrors();
    $ft = Fakultas::firstOrFail();
    expect($ft->getTranslation('nama', 'en'))->toBe('Faculty of Engineering');

    Livewire::actingAs($baak)->test(ProdiForm::class)
        ->set('data.kode', '55201')->set('data.fakultas_id', $ft->id)->set('data.jenjang', 'S1')
        ->set('data.nama', ['id' => 'Informatika'])->set('data.sks_lulus', 144)->set('data.nilai_lulus', 'C')
        ->call('submit')->assertHasNoErrors();
    expect(Prodi::firstOrFail()->label())->toBe('S1 Informatika');

    Livewire::actingAs($baak)->test(ProdiForm::class)
        ->set('data.kode', '55201')->set('data.fakultas_id', $ft->id)->set('data.jenjang', 'S9')->set('data.nama', ['id' => 'X'])
        ->call('submit')->assertHasErrors(['data.kode', 'data.jenjang']);

    // A faculty with programs cannot be deleted.
    Livewire::actingAs($baak)->test(FakultasTable::class)->call('runAction', 'delete', $ft->id);
    expect(Fakultas::count())->toBe(1);
});

it('limits a kaprodi to their own program', function () {
    $own = prodi('55201');
    $other = prodi('57201');
    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$own->id]]);

    $this->actingAs($kaprodi)->get(route('dk.siakad.admin.prodi'))->assertOk();
    $this->actingAs($kaprodi)->get(route('dk.siakad.admin.ruang'))->assertForbidden();

    Livewire::actingAs($kaprodi)->test(ProdiTable::class)->assertSee('Prodi 55201')->assertDontSee('Prodi 57201');
    Livewire::actingAs($kaprodi)->test(ProdiForm::class)->call('open', ['id' => $other->id])->assertNotFound();
    Livewire::actingAs($kaprodi)->test(ProdiForm::class)->call('open', ['id' => $own->id])
        ->set('data.akreditasi', 'Unggul')->call('submit')->assertHasNoErrors();
    expect($own->fresh()->akreditasi)->toBe('Unggul');

    // Faculty scope expands to its programs.
    $baak = siakadUser('baak');
    app(DataScopes::class)->set($baak, 'baak', ['fakultas' => [$other->fakultas_id]]);
    Livewire::actingAs($baak)->test(ProdiTable::class)->assertSee('Prodi 57201')->assertDontSee('Prodi 55201');
});

it('keeps exactly one active term with a PDDikti code', function () {
    $baak = siakadUser('baak');

    Livewire::actingAs($baak)->test(SemesterForm::class)
        ->set('data.tahun', 2025)->set('data.jenis', 1)->set('data.mulai', '2025-09-01')->set('data.selesai', '2026-01-31')
        ->call('submit')->assertHasNoErrors();
    Livewire::actingAs($baak)->test(SemesterForm::class)
        ->set('data.tahun', 2025)->set('data.jenis', 2)->call('submit')->assertHasNoErrors();
    Livewire::actingAs($baak)->test(SemesterForm::class)
        ->set('data.tahun', 2025)->set('data.jenis', 1)->call('submit')->assertHasErrors('data.jenis');
    Livewire::actingAs($baak)->test(SemesterForm::class)
        ->set('data.tahun', 2026)->set('data.jenis', 1)->set('data.mulai', '2026-09-01')->set('data.selesai', '2026-01-01')
        ->call('submit')->assertHasErrors('data.selesai');

    [$ganjil, $genap] = [Semester::where('kode', '20251')->firstOrFail(), Semester::where('kode', '20252')->firstOrFail()];
    expect($ganjil->name('id'))->toBe('2025/2026 Ganjil');

    $table = Livewire::actingAs($baak)->test(SemesterTable::class);
    $table->call('runAction', 'activate', $ganjil->id);
    $table->call('runAction', 'activate', $genap->id);
    expect(Semester::active()?->kode)->toBe('20252')->and(Semester::where('aktif', true)->count())->toBe(1);

    $table->call('runAction', 'delete', $genap->id);
    expect(Semester::count())->toBe(2);
});

it('hides Siakad master data from students', function () {
    $mhs = siakadUser('mahasiswa');

    $this->actingAs($mhs)->get(route('dk.siakad.admin.prodi'))->assertForbidden();
});

it('manages courses with credits and prerequisites inside the program', function () {
    $if = prodi('55201');
    $si = prodi('57201');
    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$if->id]]);

    $form = fn () => Livewire::actingAs($kaprodi)->test(MataKuliahForm::class);
    $form()->set('data.prodi_id', $if->id)->set('data.kode', 'IF101')->set('data.nama', ['id' => 'Algoritma'])
        ->set('data.sks_tatap_muka', 2)->set('data.sks_praktikum', 1)->call('submit')->assertHasNoErrors();
    $algo = MataKuliah::firstOrFail();
    expect($algo->sks)->toBe(3);

    $foreign = MataKuliah::create(['prodi_id' => $si->id, 'kode' => 'SI101', 'nama' => ['id' => 'Sistem'], 'sks_tatap_muka' => 3]);

    $form()->set('data.prodi_id', $if->id)->set('data.kode', 'IF201')->set('data.nama', ['id' => 'Struktur Data'])
        ->set('data.sks_tatap_muka', 3)->set('data.prasyarat', [(string) $algo->id, (string) $foreign->id])->set('data.nilai_prasyarat', 'C')
        ->call('submit')->assertHasNoErrors();
    $sd = MataKuliah::where('kode', 'IF201')->firstOrFail();
    expect($sd->prasyarat->pluck('kode')->all())->toBe(['IF101']); // the other program's course is ignored

    $form()->set('data.prodi_id', $if->id)->set('data.kode', 'IF101')->set('data.nama', ['id' => 'Dobel'])->set('data.sks_tatap_muka', 2)
        ->call('submit')->assertHasErrors('data.kode');
    $form()->set('data.prodi_id', $si->id)->set('data.kode', 'X1')->set('data.nama', ['id' => 'Bukan prodiku'])->set('data.sks_tatap_muka', 2)
        ->call('submit')->assertHasErrors('data.prodi_id');
    $form()->set('data.prodi_id', $if->id)->set('data.kode', 'IF000')->set('data.nama', ['id' => 'Nol SKS'])
        ->call('submit')->assertHasErrors('data.sks_tatap_muka');
});

it('builds a curriculum per semester and protects used courses', function () {
    $if = prodi('55201');
    $baak = siakadUser('baak');
    $mk = fn (string $kode, int $sks) => MataKuliah::create(['prodi_id' => $if->id, 'kode' => $kode, 'nama' => ['id' => 'MK '.$kode], 'sks_tatap_muka' => $sks]);
    [$a, $b, $c] = [$mk('IF101', 3), $mk('IF102', 2), $mk('IF201', 4)];

    Livewire::actingAs($baak)->test(KurikulumForm::class)
        ->set('data.prodi_id', $if->id)->set('data.nama', 'Kurikulum 2024')->set('data.tahun_mulai', 2024)->call('submit')->assertHasNoErrors();
    $kur = Kurikulum::firstOrFail();

    $this->actingAs($baak)->get(route('dk.siakad.admin.kurikulum.show', $kur))->assertOk()->assertSee('Kurikulum 2024');

    $isi = Livewire::actingAs($baak)->test(KurikulumIsi::class, ['kurikulumId' => $kur->id]);
    $isi->set('mataKuliah', [(string) $a->id, (string) $b->id])->set('semester', 1)->call('add')->assertHasNoErrors();
    $isi->set('mataKuliah', [(string) $c->id])->set('semester', 2)->set('wajib', false)->call('add')->assertHasNoErrors();
    $isi->set('mataKuliah', [(string) $a->id])->set('semester', 3)->call('add')->assertHasErrors('mataKuliah.0'); // already in
    $isi->call('move', $b->id, 2)->assertSee('Semester 2');

    expect($kur->mataKuliah()->wherePivot('semester', 2)->pluck('kode')->sort()->values()->all())->toBe(['IF102', 'IF201'])
        ->and((int) $kur->mataKuliah()->sum('sks'))->toBe(9);

    Livewire::actingAs($baak)->test(MataKuliahTable::class)->call('runAction', 'delete', $a->id);
    expect($a->fresh())->not->toBeNull();
    Livewire::actingAs($baak)->test(ProdiTable::class)->call('runAction', 'delete', $if->id);
    expect($if->fresh())->not->toBeNull();

    $isi->call('remove', $a->id);
    Livewire::actingAs($baak)->test(MataKuliahTable::class)->call('runAction', 'delete', $a->id);
    expect($a->fresh())->toBeNull();

    // Other programs' curricula are out of reach for a kaprodi.
    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [prodi('57201')->id]]);
    $this->actingAs($kaprodi)->get(route('dk.siakad.admin.kurikulum.show', $kur))->assertNotFound();
});

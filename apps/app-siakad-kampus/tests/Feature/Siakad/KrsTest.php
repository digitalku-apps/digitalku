<?php

use App\Models\User;
use App\Siakad\Akademik\Models\Kurikulum;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Krs\Contracts\KrsRequirement;
use App\Siakad\Krs\KrsException;
use App\Siakad\Krs\KrsService;
use App\Siakad\Krs\Livewire\KrsEditor;
use App\Siakad\Krs\Livewire\KrsTable;
use App\Siakad\Krs\Livewire\Perwalian;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Krs\Notifications\KrsDiajukan;
use App\Siakad\Krs\Notifications\KrsDiputuskan;
use App\Siakad\Orang\Akun;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Kelas;
use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** A signed-in account for a lecturer / student record (role + "self" scope, like the real flow). */
function akunUntuk(Dosen|Mahasiswa $orang): User
{
    app(PermissionRegistry::class)->sync();
    $role = $orang instanceof Dosen ? 'dosen' : 'mahasiswa';
    $username = $orang instanceof Dosen ? (string) $orang->nidn : $orang->nim;
    $user = app(Akun::class)->sync(null, $username, $orang->nama, null, $role, true, 'x')['user'];
    $user->forceFill(['password_change_required' => false])->save();
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');
    $orang->forceFill(['user_id' => $user->getKey()])->saveQuietly();

    return User::query()->findOrFail($user->getKey());
}

function krsSemester(bool $open = true): Semester
{
    $s = Semester::create(['tahun' => 2025, 'jenis' => 1,
        'krs_mulai' => $open ? now()->subDay() : now()->subMonth(), 'krs_selesai' => $open ? now()->addWeek() : now()->subWeeks(2)]);
    $s->activate();

    return $s;
}

/** @return array{prodi: Prodi, semester: Semester, wali: Dosen, waliUser: User, mhs: Mahasiswa, mhsUser: User, a: Kelas, b: Kelas} */
function krsDunia(bool $open = true): array
{
    $prodi = prodi('55201');
    $semester = krsSemester($open);
    $wali = Dosen::create(['nama' => 'Wali', 'nidn' => '0401', 'prodi_id' => $prodi->id]);
    $mhs = mahasiswa('2025000001', $prodi->id, ['dosen_wali_id' => $wali->id]);
    $a = kelas(mk($prodi, 'IF101', 3), $semester);
    $a->jadwal()->create(['hari' => 1, 'jam_mulai' => '07:30:00', 'jam_selesai' => '09:10:00']);
    $b = kelas(mk($prodi, 'IF102', 3), $semester);
    $b->jadwal()->create(['hari' => 2, 'jam_mulai' => '07:30:00', 'jam_selesai' => '09:10:00']);

    return ['prodi' => $prodi, 'semester' => $semester, 'wali' => $wali, 'waliUser' => akunUntuk($wali), 'mhs' => $mhs, 'mhsUser' => akunUntuk($mhs), 'a' => $a, 'b' => $b];
}

it('runs the main flow: student fills and submits, advisor approves', function () {
    Notification::fake();
    $w = krsDunia();

    $this->actingAs($w['mhsUser'])->get(route('dk.siakad.admin.krs.saya'))->assertOk()->assertSee('IF101');
    $krs = Krs::withoutDataScope()->sole();
    expect($krs->batas_sks)->toBe(20)->and($krs->user_id)->toBe($w['mhsUser']->id);

    Livewire::actingAs($w['mhsUser'])->test(KrsEditor::class, ['krsId' => $krs->id])
        ->call('add', $w['a']->id)->assertSet('error', null)
        ->call('add', $w['b']->id)->assertSet('error', null)
        ->call('submit')->assertSet('error', null);

    $krs->refresh();
    expect($krs->status)->toBe(Krs::DIAJUKAN)->and($krs->totalSks())->toBe(6)->and($krs->dosen_wali_id)->toBe($w['wali']->id);
    Notification::assertSentTo($w['waliUser'], KrsDiajukan::class);

    // Submitted: the student can no longer change it.
    Livewire::actingAs($w['mhsUser'])->test(KrsEditor::class, ['krsId' => $krs->id])->call('remove', $krs->detail()->first()->id)->assertForbidden();

    $this->actingAs($w['waliUser'])->get(route('dk.siakad.admin.perwalian'))->assertOk()->assertSee('2025000001');
    Livewire::actingAs($w['waliUser'])->test(KrsEditor::class, ['krsId' => $krs->id])
        ->assertSee(__('siakad::siakad.krs.approve'))->set('catatan', 'Semangat')->call('approve')->assertSet('error', null);

    $krs->refresh();
    expect($krs->status)->toBe(Krs::DISETUJUI)->and($krs->catatan)->toBe('Semangat')->and($krs->disetujui_oleh)->toBe($w['waliUser']->id);
    Notification::assertSentTo($w['mhsUser'], KrsDiputuskan::class, fn ($n) => $n->approved);
    $this->actingAs($w['mhsUser'])->get(route('dk.siakad.admin.krs.cetak', $krs))->assertOk()->assertSee('IF102');
});

it('returns with a required note; the student can revise, withdraw and resubmit', function () {
    Notification::fake();
    $w = krsDunia();
    $krs = app(KrsService::class)->forMahasiswa($w['mhs'], $w['semester']);
    app(KrsService::class)->add($krs, $w['a']);
    app(KrsService::class)->submit($krs);

    Livewire::actingAs($w['waliUser'])->test(KrsEditor::class, ['krsId' => $krs->id])
        ->call('returnKrs')->assertSet('error', __('siakad::siakad.krs.err.note_required'))
        ->set('catatan', 'Tambah IF102')->call('returnKrs')->assertSet('error', null);
    expect($krs->refresh()->status)->toBe(Krs::DIKEMBALIKAN);
    Notification::assertSentTo($w['mhsUser'], KrsDiputuskan::class, fn ($n) => ! $n->approved && $n->catatan === 'Tambah IF102');

    Livewire::actingAs($w['mhsUser'])->test(KrsEditor::class, ['krsId' => $krs->id])
        ->assertSee('Tambah IF102')->call('add', $w['b']->id)->call('submit')->assertSet('error', null)
        ->call('withdraw')->assertSet('error', null);
    expect($krs->refresh()->status)->toBe(Krs::DRAF)->and($krs->totalSks())->toBe(6);
});

it('enforces the SKS limit, schedule clashes, same course, quota and prerequisites', function () {
    $w = krsDunia();
    $service = app(KrsService::class);
    $krs = $service->forMahasiswa($w['mhs'], $w['semester']);
    $editor = fn () => Livewire::actingAs($w['mhsUser'])->test(KrsEditor::class, ['krsId' => $krs->id]);

    // Clash: another class of a different course at the same time as A.
    $clash = kelas(mk($w['prodi'], 'IF103', 2), $w['semester']);
    $clash->jadwal()->create(['hari' => 1, 'jam_mulai' => '08:00:00', 'jam_selesai' => '09:40:00']);
    $editor()->call('add', $w['a']->id)->call('add', $clash->id)->assertSet('error', fn ($e) => str_contains((string) $e, 'IF101'));

    // Same course, other class.
    $a2 = kelas($w['a']->mataKuliah, $w['semester'], 'B');
    $editor()->call('add', $a2->id)->assertSet('error', __('siakad::siakad.krs.err.same_course', ['mk' => $w['a']->mataKuliah->label()]));

    // Quota.
    $w['b']->update(['kuota' => 1]);
    $other = mahasiswa('2025000002', $w['prodi']->id);
    $service->add($service->forMahasiswa($other, $w['semester']), $w['b']);
    $editor()->call('add', $w['b']->id)->assertSet('error', __('siakad::siakad.krs.err.full', ['kelas' => $w['b']->label()]));

    // Limit: 20 by default.
    $big = kelas(mk($w['prodi'], 'IF199', 18), $w['semester']);
    $editor()->call('add', $big->id)->assertSet('error', __('siakad::siakad.krs.err.sks', ['total' => 21, 'batas' => 20]));

    // Prerequisite: IF201 needs IF100 ≥ C.
    $pra = mk($w['prodi'], 'IF100', 2);
    $lanjut = mk($w['prodi'], 'IF201', 3);
    $lanjut->prasyarat()->attach($pra->id, ['nilai_minimal' => 'C']);
    $kLanjut = kelas($lanjut, $w['semester']);
    $editor()->call('add', $kLanjut->id)->assertSet('error', fn ($e) => str_contains((string) $e, 'IF100'));

    // Passed IF100 last year with B → allowed; previous IPS (B×2 + D×3) / 5 = 1.80 → limit 15.
    $lalu = Semester::create(['tahun' => 2024, 'jenis' => 2]);
    $old = Krs::withoutDataScope()->create(['mahasiswa_id' => $w['mhs']->id, 'semester_id' => $lalu->id, 'prodi_id' => $w['prodi']->id, 'status' => Krs::DISETUJUI, 'batas_sks' => 20]);
    $old->detail()->create(['kelas_id' => kelas($pra, $lalu)->id, 'mata_kuliah_id' => $pra->id, 'sks' => 2, 'nilai_huruf' => 'B', 'bobot' => 3.0]);
    $mkD = mk($w['prodi'], 'IF050', 3);
    $old->detail()->create(['kelas_id' => kelas($mkD, $lalu)->id, 'mata_kuliah_id' => $mkD->id, 'sks' => 3, 'nilai_huruf' => 'D', 'bobot' => 1.0]);
    $editor()->call('add', $kLanjut->id)->assertSet('error', null);

    expect($service->batasSks($w['mhs'], $w['semester']))->toMatchArray(['sks' => 15, 'ips' => 1.8, 'basis' => 'ips']);
});

it('uses the curriculum package for first-term students', function () {
    $w = krsDunia();
    $kur = Kurikulum::create(['prodi_id' => $w['prodi']->id, 'nama' => 'K2025', 'tahun_mulai' => 2025]);
    $kur->mataKuliah()->attach($w['a']->mata_kuliah_id, ['semester' => 1, 'wajib' => true]);
    $kur->mataKuliah()->attach($w['b']->mata_kuliah_id, ['semester' => 1, 'wajib' => true]);
    $w['mhs']->update(['kurikulum_id' => $kur->id, 'semester_masuk_id' => $w['semester']->id]);

    expect(app(KrsService::class)->batasSks($w['mhs']->fresh(), $w['semester']))->toMatchArray(['sks' => 6, 'basis' => 'paket', 'semester_ke' => 1]);
});

it('denies access across students, advisors and programs', function () {
    $w = krsDunia();
    $krs = app(KrsService::class)->forMahasiswa($w['mhs'], $w['semester']);
    app(KrsService::class)->add($krs, $w['a']);
    app(KrsService::class)->submit($krs);

    // Another student of the same program.
    $lain = mahasiswa('2025000009', $w['prodi']->id);
    $lainUser = akunUntuk($lain);
    $this->actingAs($lainUser)->get(route('dk.siakad.admin.krs.show', $krs))->assertForbidden();
    $this->actingAs($lainUser)->get(route('dk.siakad.admin.krs.cetak', $krs))->assertForbidden();
    Livewire::actingAs($lainUser)->test(KrsEditor::class, ['krsId' => $krs->id])->assertForbidden();
    $this->actingAs($lainUser)->get(route('dk.siakad.admin.krs'))->assertForbidden();
    $this->actingAs($lainUser)->get(route('dk.siakad.admin.perwalian'))->assertForbidden();

    // A lecturer who is not the advisor.
    $bukanWali = akunUntuk(Dosen::create(['nama' => 'Lain', 'nidn' => '0402', 'prodi_id' => $w['prodi']->id]));
    $this->actingAs($bukanWali)->get(route('dk.siakad.admin.krs.show', $krs))->assertForbidden();
    $this->actingAs($bukanWali)->get(route('dk.siakad.admin.perwalian'))->assertOk()->assertDontSee('2025000001');
    $this->actingAs($bukanWali)->get(route('dk.siakad.admin.krs.saya'))->assertForbidden();
    Livewire::actingAs($bukanWali)->test(Perwalian::class)->set('selected', [(string) $krs->id])->call('approveSelected')->assertForbidden();
    expect($krs->refresh()->status)->toBe(Krs::DIAJUKAN);

    // Kaprodi of another program: not visible; of the same program: read-only.
    $prodiLain = prodi('55202');
    $kaprodiLain = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodiLain, 'kaprodi', ['prodi' => [$prodiLain->id]]);
    $this->actingAs($kaprodiLain)->get(route('dk.siakad.admin.krs.show', $krs))->assertForbidden();
    Livewire::actingAs($kaprodiLain)->test(KrsTable::class)->assertDontSee('2025000001');

    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$w['prodi']->id]]);
    $this->actingAs($kaprodi)->get(route('dk.siakad.admin.krs.show', $krs))->assertOk();
    Livewire::actingAs($kaprodi)->test(KrsTable::class)->assertSee('2025000001');
    Livewire::actingAs($kaprodi)->test(KrsEditor::class, ['krsId' => $krs->id])->assertDontSee(__('siakad::siakad.krs.approve'))->call('approve')->assertForbidden();
});

it('lets only BAAK change a KRS outside the period', function () {
    $w = krsDunia(open: false);
    $krs = app(KrsService::class)->forMahasiswa($w['mhs'], $w['semester']);

    Livewire::actingAs($w['mhsUser'])->test(KrsEditor::class, ['krsId' => $krs->id])
        ->assertSee(__('siakad::siakad.krs.outside_period', ['mulai' => $w['semester']->krs_mulai->translatedFormat('j M Y'), 'selesai' => $w['semester']->krs_selesai->translatedFormat('j M Y')]))
        ->call('add', $w['a']->id)->assertForbidden();

    $baak = siakadUser('baak');
    Livewire::actingAs($baak)->test(KrsEditor::class, ['krsId' => $krs->id])->call('add', $w['a']->id)->assertSet('error', null)
        ->call('submit')->call('approve')->assertSet('error', null);
    expect($krs->refresh()->status)->toBe(Krs::DISETUJUI);
});

it('approves directly when advisor approval is off, and honours extra requirements', function () {
    Notification::fake();
    $w = krsDunia();
    $service = app(KrsService::class);

    $this->app->bind('test.krs.unpaid', fn () => new class implements KrsRequirement
    {
        public function failure(Mahasiswa $mahasiswa, Semester $semester): ?string
        {
            return 'Tagihan belum lunas';
        }
    });
    $this->app->tag(['test.krs.unpaid'], KrsRequirement::TAG);
    $krs = $service->forMahasiswa($w['mhs'], $w['semester']);
    $service->add($krs, $w['a']);
    Livewire::actingAs($w['mhsUser'])->test(KrsEditor::class, ['krsId' => $krs->id])->call('submit')->assertSet('error', 'Tagihan belum lunas');
    expect($krs->refresh()->status)->toBe(Krs::DRAF);

    $this->app->forgetInstance('test.krs.unpaid');
    $this->app->bind('test.krs.unpaid', fn () => new class implements KrsRequirement
    {
        public function failure(Mahasiswa $mahasiswa, Semester $semester): ?string
        {
            return null;
        }
    });
    settings()->set('akademik.krs.persetujuan_wali', false);
    $service->submit($krs);
    expect($krs->refresh()->status)->toBe(Krs::DISETUJUI);
    Notification::assertNotSentTo($w['waliUser'], KrsDiajukan::class);
});

it('bulk approves only the advisor\'s own students and blocks inactive students', function () {
    $w = krsDunia();
    $service = app(KrsService::class);
    $krs = $service->forMahasiswa($w['mhs'], $w['semester']);
    $service->add($krs, $w['a']);
    $service->submit($krs);

    Livewire::actingAs($w['waliUser'])->test(Perwalian::class)->assertSee('2025000001')
        ->set('selected', [(string) $krs->id])->call('approveSelected')->assertDispatched('dk-toast');
    expect($krs->refresh()->status)->toBe(Krs::DISETUJUI);

    $cuti = mahasiswa('2025000003', $w['prodi']->id);
    $cuti->changeStatus('cuti');
    $k2 = $service->forMahasiswa($cuti->fresh(), $w['semester']);
    expect(fn () => $service->add($k2, $w['a']))->toThrow(KrsException::class, __('siakad::siakad.krs.err.not_active'));
});

<?php

use App\Siakad\Krs\KrsService;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Kelas;
use App\Siakad\Presensi\Kehadiran;
use App\Siakad\Presensi\Livewire\PresensiKelas;
use App\Siakad\Presensi\Models\Pertemuan;
use App\Siakad\Presensi\Models\Presensi;
use Digitalku\Core\Access\Scopes\DataScopes;
use Digitalku\Modules\Attendance\Attendance;
use Digitalku\Modules\Attendance\CheckInException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** Approved KRS of $mhs containing $kelas. */
function ambilKelas(Mahasiswa $mhs, Kelas $kelas, string $status = Krs::DISETUJUI): void
{
    $krs = app(KrsService::class)->forMahasiswa($mhs, $kelas->semester);
    app(KrsService::class)->add($krs, $kelas);
    $krs->forceFill(['status' => $status])->save();
}

/** @return array<string, mixed> */
function presensiDunia(): array
{
    $prodi = prodi('55201');
    $semester = krsSemester();
    $dosen = Dosen::create(['nama' => 'Pengampu', 'nidn' => '0401', 'prodi_id' => $prodi->id]);
    $kelas = kelas(mk($prodi, 'IF101'), $semester);
    $kelas->dosen()->attach($dosen->id, ['rencana_pertemuan' => 16]);
    $lain = kelas(mk($prodi, 'IF102'), $semester);
    $m1 = mahasiswa('2025000001', $prodi->id);
    $m2 = mahasiswa('2025000002', $prodi->id);
    $draf = mahasiswa('2025000003', $prodi->id);
    ambilKelas($m1, $kelas);
    ambilKelas($m2, $kelas);
    ambilKelas($draf, $kelas, Krs::DRAF); // not a participant

    return compact('prodi', 'semester', 'dosen', 'kelas', 'lain', 'm1', 'm2', 'draf') + ['dosenUser' => akunUntuk($dosen), 'm1User' => akunUntuk($m1)];
}

function bukaPertemuan($test, string $jenis = 'kuliah', string $topik = 'Pengantar')
{
    return $test->call('startCreate')->set('baru.jenis', $jenis)->set('baru.topik', $topik)->call('create')->assertHasNoErrors();
}

it('lets the lecturer open meetings, mark attendance and see the recap with exam eligibility', function () {
    $w = presensiDunia();
    $this->actingAs($w['dosenUser'])->get(route('dk.siakad.admin.mengajar'))->assertOk()->assertSee('IF101')->assertDontSee('IF102')->assertSee(helpMark('presensi.help.teaching'), false);
    $this->actingAs($w['dosenUser'])->get(route('dk.siakad.admin.presensi.kelas', $w['kelas']))->assertOk()
        ->assertSee(helpMark('presensi.help.meetings'), false)->assertSee(helpMark('presensi.help.recap'), false);

    $lw = Livewire::actingAs($w['dosenUser'])->test(PresensiKelas::class, ['kelasId' => $w['kelas']->id]);
    bukaPertemuan($lw);
    $p1 = Pertemuan::query()->sole();
    expect($p1->ke)->toBe(1)->and($p1->dosen_id)->toBe($w['dosen']->id)
        ->and($p1->presensi()->pluck('status', 'mahasiswa_id')->all())->toBe([$w['m1']->id => 'hadir', $w['m2']->id => 'hadir']); // draft KRS excluded

    // Meetings 2–4: m2 absent in 2 and 3, sick in 4 → 1/4 = 25%.
    foreach (['alpa', 'alpa', 'sakit'] as $i => $status) {
        bukaPertemuan($lw, topik: 'Materi '.($i + 2));
        $lw->set('status.'.$w['m2']->id, $status)->set('keterangan.'.$w['m2']->id, $status === 'sakit' ? 'Surat dokter' : '')->call('save');
    }
    bukaPertemuan($lw, 'uts', 'UTS'); // not counted
    $lw->set('status.'.$w['m1']->id, 'alpa')->call('save');

    $kehadiran = app(Kehadiran::class);
    $rekap = $kehadiran->rekap($w['kelas'])->keyBy(fn ($r) => $r['mahasiswa']->nim);
    expect($rekap['2025000001'])->toMatchArray(['hadir' => 4, 'alpa' => 0, 'persen' => 100.0, 'memenuhi' => true])
        ->and($rekap['2025000002'])->toMatchArray(['hadir' => 1, 'alpa' => 2, 'sakit' => 1, 'persen' => 25.0, 'memenuhi' => false])
        ->and($kehadiran->tidakMemenuhi($w['kelas'])->pluck('nim')->all())->toBe(['2025000002'])
        ->and($kehadiran->memenuhiSyaratUjian($w['m1'], $w['kelas']))->toBeTrue()
        ->and($kehadiran->memenuhiSyaratUjian($w['m2'], $w['kelas']))->toBeFalse()
        ->and($kehadiran->memenuhiSyaratUjian($w['draf'], $w['kelas']))->toBeFalse()
        ->and(Presensi::query()->where('keterangan', 'Surat dokter')->count())->toBe(1);

    $lw->assertSee(__('siakad::siakad.presensi.not_eligible_title', ['min' => 75]));

    // The minimum comes from Settings.
    settings()->set('akademik.perkuliahan.kehadiran_minimal', 20);
    expect($kehadiran->memenuhiSyaratUjian($w['m2'], $w['kelas']))->toBeTrue();

    // Meeting numbers are unique per class.
    $lw->call('startCreate')->set('baru.ke', 1)->set('baru.topik', 'Dobel')->call('create')->assertHasErrors('baru.ke');
});

it('shows students only their own attendance', function () {
    $w = presensiDunia();
    $lw = Livewire::actingAs($w['dosenUser'])->test(PresensiKelas::class, ['kelasId' => $w['kelas']->id]);
    bukaPertemuan($lw);
    $lw->set('status.'.$w['m2']->id, 'alpa')->call('save');

    $this->actingAs($w['m1User'])->get(route('dk.siakad.admin.presensi.saya'))->assertOk()
        ->assertSee('IF101')->assertSee('100%')->assertDontSee('2025000002');

    // No access to the class page, the component or the lecturer page.
    $this->actingAs($w['m1User'])->get(route('dk.siakad.admin.presensi.kelas', $w['kelas']))->assertForbidden();
    Livewire::actingAs($w['m1User'])->test(PresensiKelas::class, ['kelasId' => $w['kelas']->id])->assertForbidden();
    $this->actingAs($w['m1User'])->get(route('dk.siakad.admin.mengajar'))->assertForbidden();
    $this->actingAs($w['dosenUser'])->get(route('dk.siakad.admin.presensi.saya'))->assertForbidden();
});

it('denies lecturers who do not teach the class and staff outside their program', function () {
    $w = presensiDunia();

    // Lecturer of the class cannot open another class.
    $this->actingAs($w['dosenUser'])->get(route('dk.siakad.admin.presensi.kelas', $w['lain']))->assertForbidden();
    Livewire::actingAs($w['dosenUser'])->test(PresensiKelas::class, ['kelasId' => $w['lain']->id])->assertForbidden();

    // Another lecturer cannot open or edit this class.
    $bukan = akunUntuk(Dosen::create(['nama' => 'Lain', 'nidn' => '0402', 'prodi_id' => $w['prodi']->id]));
    $this->actingAs($bukan)->get(route('dk.siakad.admin.presensi.kelas', $w['kelas']))->assertForbidden();
    Livewire::actingAs($bukan)->test(PresensiKelas::class, ['kelasId' => $w['kelas']->id])->assertForbidden();

    // Kaprodi of another program: denied. Same program: read-only.
    $kaprodiLain = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodiLain, 'kaprodi', ['prodi' => [prodi('55202')->id]]);
    $this->actingAs($kaprodiLain)->get(route('dk.siakad.admin.presensi.kelas', $w['kelas']))->assertForbidden();

    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$w['prodi']->id]]);
    $this->actingAs($kaprodi)->get(route('dk.siakad.admin.presensi.kelas', $w['kelas']))->assertOk()->assertSee('2025000001');
    Livewire::actingAs($kaprodi)->test(PresensiKelas::class, ['kelasId' => $w['kelas']->id])
        ->assertDontSee(__('siakad::siakad.presensi.open'))->call('startCreate')->assertForbidden();

    // BAAK within scope may correct attendance.
    $baak = siakadUser('baak');
    bukaPertemuan(Livewire::actingAs($baak)->test(PresensiKelas::class, ['kelasId' => $w['kelas']->id]));
    expect(Pertemuan::query()->count())->toBe(1);

    // BAAK limited to another program: denied.
    $baakLain = siakadUser('baak');
    app(DataScopes::class)->set($baakLain, 'baak', ['prodi' => [prodi('55203')->id]]);
    Livewire::actingAs($baakLain)->test(PresensiKelas::class, ['kelasId' => $w['kelas']->id])->assertForbidden();
});

it('lets students check in themselves with the code the lecturer opens; the rest become absent on close', function () {
    $w = presensiDunia();
    $c = Livewire::actingAs($w['dosenUser'])->test(PresensiKelas::class, ['kelasId' => $w['kelas']->id]);
    bukaPertemuan($c);
    $pertemuan = Pertemuan::query()->sole();
    $c->assertSeeHtml('data-siakad-self-checkin');
    Presensi::query()->where('pertemuan_id', $pertemuan->id)->where('mahasiswa_id', $w['m2']->id)->update(['status' => 'izin']);

    $att = app(Attendance::class);
    $draf = akunUntuk($w['draf']);
    expect(fn () => $att->open($w['m1User'], 'siakad.pertemuan', (string) $pertemuan->id))->toThrow(Exception::class); // students cannot host
    $session = $att->open($w['dosenUser'], 'siakad.pertemuan', (string) $pertemuan->id);
    $code = $att->codeFor($session);

    $att->checkIn($w['m1User'], $code);
    expect(Presensi::query()->where('pertemuan_id', $pertemuan->id)->where('mahasiswa_id', $w['m1']->id)->value('status'))->toBe('hadir');
    expect(fn () => $att->checkIn($draf, $code))->toThrow(CheckInException::class); // KRS not approved

    // A third enrolled student who did not check in becomes absent; izin stays.
    $m3 = mahasiswa('2025000004', $w['prodi']->id);
    ambilKelas($m3, $w['kelas']);
    Presensi::query()->create(['pertemuan_id' => $pertemuan->id, 'mahasiswa_id' => $m3->id, 'status' => 'hadir']);
    $att->close($session);
    $status = Presensi::query()->where('pertemuan_id', $pertemuan->id)->pluck('status', 'mahasiswa_id');
    expect($status[$w['m1']->id])->toBe('hadir')->and($status[$w['m2']->id])->toBe('izin')->and($status[$m3->id])->toBe('alpa');

    $this->actingAs($w['m1User'])->get(route('dk.attendance.admin.index'))->assertOk();
});

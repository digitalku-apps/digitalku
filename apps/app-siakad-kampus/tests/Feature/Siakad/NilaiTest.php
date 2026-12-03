<?php

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Akademik\Skala;
use App\Siakad\Krs\KrsService;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Krs\Models\KrsDetail;
use App\Siakad\Nilai\Livewire\NilaiKelas;
use App\Siakad\Nilai\NilaiException;
use App\Siakad\Nilai\Penilaian;
use App\Siakad\Nilai\Rekap;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Presensi\Livewire\PresensiKelas;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** @return array<string, mixed> */
function nilaiDunia(): array
{
    $prodi = prodi('55201');
    $semester = krsSemester();
    $dosen = Dosen::create(['nama' => 'Pengampu', 'nidn' => '0401', 'prodi_id' => $prodi->id]);
    $kelas = kelas(mk($prodi, 'IF101', 3), $semester);
    $kelas->dosen()->attach($dosen->id, ['rencana_pertemuan' => 16]);
    $m1 = mahasiswa('2025000001', $prodi->id, ['dosen_wali_id' => $dosen->id]);
    $m2 = mahasiswa('2025000002', $prodi->id);
    foreach ([$m1, $m2] as $m) {
        $krs = app(KrsService::class)->forMahasiswa($m, $semester);
        app(KrsService::class)->add($krs, $kelas);
        $krs->forceFill(['status' => Krs::DISETUJUI])->save();
    }

    return compact('prodi', 'semester', 'dosen', 'kelas', 'm1', 'm2') + ['dosenUser' => akunUntuk($dosen), 'm1User' => akunUntuk($m1)];
}

/** A published grade: approved KRS row in a locked class. */
function nilaiTerbit(Mahasiswa $m, Semester $s, MataKuliah $mk, string $huruf): void
{
    $kelas = kelas($mk, $s, 'N'.$mk->id);
    $kelas->forceFill(['nilai_dikunci_at' => now()])->save();
    $krs = Krs::withoutDataScope()->firstOrCreate(['mahasiswa_id' => $m->id, 'semester_id' => $s->id],
        ['prodi_id' => $m->prodi_id, 'user_id' => $m->user_id, 'status' => Krs::DISETUJUI, 'batas_sks' => 24]);
    $krs->detail()->create(['kelas_id' => $kelas->id, 'mata_kuliah_id' => $mk->id, 'sks' => $mk->sks, 'nilai_huruf' => $huruf, 'bobot' => Skala::untuk($m->prodi_id)->bobot($huruf)]);
}

it('grades a class: components total 100, scores, letters, lock & publish, audit trail', function () {
    $w = nilaiDunia();
    // One lecture, m2 absent → attendance m1 100%, m2 0% (below 75%).
    $p = Livewire::actingAs($w['dosenUser'])->test(PresensiKelas::class, ['kelasId' => $w['kelas']->id])
        ->call('startCreate')->set('baru.topik', 'Pengantar')->call('create');
    $p->set('status.'.$w['m2']->id, 'alpa')->call('save');

    $this->actingAs($w['dosenUser'])->get(route('dk.siakad.admin.nilai.kelas', $w['kelas']))->assertOk()
        ->assertSee(helpMark('nilai.help.components'), false)->assertSee(helpMark('nilai.help.sheet'), false);
    $lw = Livewire::actingAs($w['dosenUser'])->test(NilaiKelas::class, ['kelasId' => $w['kelas']->id])
        ->assertSee('Kehadiran')->assertSee(__('siakad::siakad.nilai.attendance_warning', ['min' => 75]));
    $komponen = $w['kelas']->komponen()->get()->keyBy('nama');
    expect($komponen->keys()->all())->toBe(['Kehadiran', 'Tugas', 'UTS', 'UAS'])->and($komponen['Kehadiran']->sumber)->toBe('presensi');

    // Weights must total 100.
    $lw->call('startKomponen')->set('komponenForm.1.bobot', '10')->call('saveKomponen')
        ->assertSet('error', __('siakad::siakad.nilai.err.total', ['total' => '90']));
    $lw->set('komponenForm.1.bobot', '20')->call('saveKomponen')->assertSet('error', null);
    $k = $w['kelas']->komponen()->get()->keyBy('nama');

    // m1: 100×10% + 80×20% + 70×30% + 90×40% = 83 → A- ; m2: 0 + 60×20% + 50×30% + 40×40% = 43 → D.
    $d1 = $w['m1']->id;
    $detail = fn (Mahasiswa $m) => KrsDetail::query()->whereHas('krs', fn ($q) => $q->withoutGlobalScopes()->where('mahasiswa_id', $m->id))->sole();
    $lw->set('nilai.'.$detail($w['m1'])->id.'.'.$k['Tugas']->id, '80')->set('nilai.'.$detail($w['m1'])->id.'.'.$k['UTS']->id, '70')
        ->set('nilai.'.$detail($w['m1'])->id.'.'.$k['UAS']->id, '90')->call('save')->assertSet('error', null);

    // Incomplete → cannot lock.
    $lw->call('lock')->assertSet('error', __('siakad::siakad.nilai.err.incomplete', ['nim' => '2025000002']));
    // Components are fixed once scores exist.
    expect(fn () => app(Penilaian::class)->setKomponen($w['kelas']->fresh(), [['nama' => 'UAS', 'bobot' => 100]]))
        ->toThrow(NilaiException::class, __('siakad::siakad.nilai.err.has_scores'));

    $lw->set('nilai.'.$detail($w['m2'])->id.'.'.$k['Tugas']->id, '60')->set('nilai.'.$detail($w['m2'])->id.'.'.$k['UTS']->id, '50')
        ->set('nilai.'.$detail($w['m2'])->id.'.'.$k['UAS']->id, '40')->call('lock')->assertSet('error', null);

    expect($detail($w['m1'])->only(['nilai_angka', 'nilai_huruf', 'bobot']))->toEqual(['nilai_angka' => 83, 'nilai_huruf' => 'A-', 'bobot' => 3.7])
        ->and($detail($w['m2'])->nilai_huruf)->toBe('D')
        ->and($w['kelas']->fresh()->nilaiTerkunci())->toBeTrue();

    // Locked: the lecturer can no longer change anything.
    Livewire::actingAs($w['dosenUser'])->test(NilaiKelas::class, ['kelasId' => $w['kelas']->id])->call('save')->assertForbidden();

    // Audit: before/after per change, lock event.
    $changes = DB::table('dk_audit_log')->where('event', 'siakad.nilai.changed')->get();
    expect($changes)->not->toBeEmpty()
        ->and(json_decode($changes->last()->properties, true))->toHaveKeys(['before', 'after'])
        ->and(DB::table('dk_audit_log')->where('event', 'siakad.nilai.locked')->exists())->toBeTrue();
});

it('lets BAAK unlock with a reason for correction; students see grades only while published', function () {
    $w = nilaiDunia();
    $w['kelas']->komponen()->create(['nama' => 'UAS', 'bobot' => 100]);
    $pen = app(Penilaian::class);
    $details = $pen->peserta($w['kelas']);
    $komp = $w['kelas']->komponen()->first();
    $pen->simpan($w['kelas'], [$details[0]->id => [$komp->id => 90], $details[1]->id => [$komp->id => 75]]);

    // Draft: hidden from the student.
    $this->actingAs($w['m1User'])->get(route('dk.siakad.admin.khs'))->assertOk()
        ->assertSee(__('siakad::siakad.nilai.not_published'))->assertDontSee('>A<', false);
    $this->actingAs($w['m1User'])->get(route('dk.siakad.admin.transkrip'))->assertOk()->assertSee(__('siakad::siakad.nilai.transkrip_empty'));
    expect(app(Rekap::class)->ipk($w['m1'])['ipk'])->toBeNull();

    $pen->kunci($w['kelas'], null);
    $this->actingAs($w['m1User'])->get(route('dk.siakad.admin.khs'))->assertOk()->assertDontSee(__('siakad::siakad.nilai.not_published'))->assertSee('4.00');
    $this->actingAs($w['m1User'])->get(route('dk.siakad.admin.transkrip'))->assertOk()->assertSee('IF101')->assertSee(helpMark('nilai.help.transkrip_table'), false);

    $baak = siakadUser('baak');
    $lw = Livewire::actingAs($baak)->test(NilaiKelas::class, ['kelasId' => $w['kelas']->id])
        ->call('unlock')->assertSet('error', __('siakad::siakad.nilai.err.reason_required'))
        ->set('alasan', 'Salah input UAS')->call('unlock')->assertSet('error', null);
    expect($w['kelas']->fresh()->nilaiTerkunci())->toBeFalse()
        ->and(json_decode((string) DB::table('dk_audit_log')->where('event', 'siakad.nilai.unlocked')->value('properties'), true)['alasan'] ?? null)->toBe('Salah input UAS');
    // Unlocked again → hidden again.
    $this->actingAs($w['m1User'])->get(route('dk.siakad.admin.khs'))->assertSee(__('siakad::siakad.nilai.not_published'));

    $this->actingAs($baak);
    $lw->set('nilai.'.$details[0]->id.'.'.$komp->id, '70')->call('lock')->assertSet('error', null);
    expect($details[0]->fresh()->nilai_huruf)->toBe('B');
});

it('computes IPS and IPK with repeated courses (best or latest) and the passed-only rule', function () {
    $prodi = prodi('55201');
    $m = mahasiswa('2024000001', $prodi->id);
    $s1 = Semester::create(['tahun' => 2024, 'jenis' => 1]);
    $s2 = Semester::create(['tahun' => 2024, 'jenis' => 2]);
    [$x, $y, $z] = [mk($prodi, 'X101', 3), mk($prodi, 'Y101', 2), mk($prodi, 'Z101', 2)];
    nilaiTerbit($m, $s1, $x, 'B');
    nilaiTerbit($m, $s1, $y, 'A');
    nilaiTerbit($m, $s1, $z, 'E');   // failed
    nilaiTerbit($m, $s2, $x, 'C');   // retake, worse
    $rekap = app(Rekap::class);

    // Default (spec §9): every graded course counts. IPS 1 = (3×3 + 4×2 + 0×2) / 7 = 2.43.
    expect($rekap->ips($m, $s1))->toBe(['ip' => 2.43, 'sks' => 7, 'sks_lulus' => 5])
        ->and($rekap->ipk($m))->toBe(['ipk' => 2.43, 'sks' => 5, 'sks_ipk' => 7])            // best: X = B
        ->and($rekap->transkrip($m)->pluck('nilai_huruf', 'kode')->all())->toBe(['X101' => 'B', 'Y101' => 'A', 'Z101' => 'E']);

    settings()->set('akademik.nilai.mengulang', 'terakhir');
    expect($rekap->ipk($m)['ipk'])->toBe(2.0)                                                 // latest: X = C → (2×3 + 4×2 + 0) / 7
        ->and($rekap->transkrip($m)->firstWhere('kode', 'X101')->nilai_huruf)->toBe('C');

    // Optional rule: only passed credits.
    settings()->set('akademik.nilai.ipk_hanya_lulus', true);
    expect($rekap->ipk($m))->toBe(['ipk' => 2.8, 'sks' => 5, 'sks_ipk' => 5]);              // latest, passed: (6 + 8) / 5
    settings()->set('akademik.nilai.mengulang', 'terbaik');
    expect($rekap->ips($m, $s1)['ip'])->toBe(3.4)                                             // (9 + 8) / 5
        ->and($rekap->ipk($m))->toBe(['ipk' => 3.4, 'sks' => 5, 'sks_ipk' => 5]);
});

it('uses the program scale for letters and the same scale for KRS prerequisites', function () {
    $prodi = prodi('55201');
    $prodi->update(['skala_nilai' => "A=80=4\nB=60=3\nC=40=2\nE=0=0"]);
    expect(Skala::untuk($prodi->id)->nilai(65))->toBe(['huruf' => 'B', 'bobot' => 3.0])
        ->and(Skala::untuk(null)->nilai(65))->toBe(['huruf' => 'B-', 'bobot' => 2.7])
        ->and(Skala::parse("A=85=4\nB=70=3"))->toBeNull(); // lowest minimum must be 0

    $m = mahasiswa('2024000002', $prodi->id);
    $pra = mk($prodi, 'IF100', 2);
    nilaiTerbit($m, Semester::create(['tahun' => 2024, 'jenis' => 1]), $pra, 'B');
    expect(app(Rekap::class)->lulus($m, $pra->id, 'B'))->toBeTrue()
        ->and(app(Rekap::class)->lulus($m, $pra->id, 'A'))->toBeFalse();
});

it('denies grade access across lecturers, students and programs', function () {
    $w = nilaiDunia();
    $w['kelas']->komponen()->create(['nama' => 'UAS', 'bobot' => 100]);

    // Students: no class sheet, no other student's KHS / transcript.
    $this->actingAs($w['m1User'])->get(route('dk.siakad.admin.nilai.kelas', $w['kelas']))->assertForbidden();
    Livewire::actingAs($w['m1User'])->test(NilaiKelas::class, ['kelasId' => $w['kelas']->id])->assertForbidden();
    $this->actingAs($w['m1User'])->get(route('dk.siakad.admin.nilai.mahasiswa.khs', $w['m2']))->assertForbidden();
    $this->actingAs($w['m1User'])->get(route('dk.siakad.admin.nilai.mahasiswa.transkrip', $w['m2']))->assertForbidden();

    // Lecturer who does not teach the class.
    $bukan = akunUntuk(Dosen::create(['nama' => 'Lain', 'nidn' => '0402', 'prodi_id' => $w['prodi']->id]));
    $this->actingAs($bukan)->get(route('dk.siakad.admin.nilai.kelas', $w['kelas']))->assertForbidden();
    Livewire::actingAs($bukan)->test(NilaiKelas::class, ['kelasId' => $w['kelas']->id])->assertForbidden();
    $this->actingAs($bukan)->get(route('dk.siakad.admin.nilai.mahasiswa.transkrip', $w['m1']))->assertForbidden();
    $this->actingAs($bukan)->get(route('dk.siakad.admin.khs'))->assertForbidden();
    // The advisor may see their advisee's transcript (m1), not others (m2).
    $this->actingAs($w['dosenUser'])->get(route('dk.siakad.admin.nilai.mahasiswa.transkrip', $w['m1']))->assertOk();
    $this->actingAs($w['dosenUser'])->get(route('dk.siakad.admin.nilai.mahasiswa.transkrip', $w['m2']))->assertForbidden();

    // Kaprodi: other program denied; own program read-only.
    $kaprodiLain = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodiLain, 'kaprodi', ['prodi' => [prodi('55202')->id]]);
    $this->actingAs($kaprodiLain)->get(route('dk.siakad.admin.nilai.kelas', $w['kelas']))->assertForbidden();
    $this->actingAs($kaprodiLain)->get(route('dk.siakad.admin.nilai.mahasiswa.transkrip', $w['m1']))->assertForbidden();

    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$w['prodi']->id]]);
    $this->actingAs($kaprodi)->get(route('dk.siakad.admin.nilai.mahasiswa.transkrip', $w['m1']))->assertOk();
    Livewire::actingAs($kaprodi)->test(NilaiKelas::class, ['kelasId' => $w['kelas']->id])
        ->assertDontSee(__('siakad::siakad.nilai.lock'))->call('save')->assertForbidden();

    // BAAK limited to another program.
    $baakLain = siakadUser('baak');
    app(DataScopes::class)->set($baakLain, 'baak', ['prodi' => [prodi('55203')->id]]);
    Livewire::actingAs($baakLain)->test(NilaiKelas::class, ['kelasId' => $w['kelas']->id])->assertForbidden();
});

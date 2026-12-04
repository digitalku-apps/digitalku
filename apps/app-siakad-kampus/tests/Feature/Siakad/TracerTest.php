<?php

use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Tracer\Livewire\AlumniTable;
use App\Siakad\Tracer\Livewire\TracerIsi;
use App\Siakad\Tracer\Livewire\TracerRekap;
use App\Siakad\Tracer\Models\Tracer;
use App\Siakad\Tracer\Rekap;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => app()->setLocale('id'));

function alumni(string $nim, int $prodiId, string $lulus = '2026-08-20'): Mahasiswa
{
    $m = mahasiswa($nim, $prodiId, ['tanggal_lulus' => $lulus, 'telepon' => '0812000'.$nim]);
    $m->forceFill(['status' => 'lulus'])->save();
    akunUntuk($m);

    return $m->refresh();
}

it('lets a graduate fill in and update the tracer study', function () {
    $m = alumni('3101', prodi('55201')->id);
    $u = $m->user;

    $this->actingAs($u)->get(route('dk.siakad.admin.tracer.isi'))->assertOk()->assertSee('Tracer study');
    $c = Livewire::actingAs($u)->test(TracerIsi::class)->assertSet('isian.telepon', '08120003101');
    $c->set('isian.status', 'bekerja')->call('simpan')->assertHasErrors(['isian.instansi', 'isian.waktu_tunggu', 'isian.kesesuaian', 'isian.jenis_instansi']);
    $c->set('isian.instansi', 'PT Maju')->set('isian.waktu_tunggu', '3')->set('isian.jenis_instansi', 'swasta')->set('isian.kesesuaian', '4')
        ->set('isian.pendapatan', '5_10')->call('simpan')->assertHasNoErrors();
    $t = Tracer::withoutDataScope()->sole();
    expect($t->status)->toBe('bekerja')->and($t->waktu_tunggu)->toBe(3)->and($t->prodi_id)->toBe($m->prodi_id)->and($t->user_id)->toBe($u->id);

    // Switching to further study clears the job answers.
    Livewire::actingAs($u)->test(TracerIsi::class)->assertSet('isian.instansi', 'PT Maju')
        ->set('isian.status', 'studi_lanjut')->set('isian.instansi', 'Universitas Negeri')->call('simpan')->assertHasNoErrors();
    $t->refresh();
    expect(Tracer::withoutDataScope()->count())->toBe(1)->and($t->status)->toBe('studi_lanjut')->and($t->waktu_tunggu)->toBeNull()->and($t->kesesuaian)->toBeNull();
});

it('only lets graduates answer', function () {
    $aktif = mahasiswa('3201', prodi('55201')->id);
    $u = akunUntuk($aktif);
    Livewire::actingAs($u)->test(TracerIsi::class)->assertSee('Tracer study diisi setelah Anda dinyatakan lulus')
        ->set('isian.status', 'mencari_kerja')->call('simpan')->assertForbidden();
    $this->actingAs(siakadUser('dosen'))->get(route('dk.siakad.admin.tracer.isi'))->assertForbidden();
});

it('summarises indicators within scope and lists graduates', function () {
    $a = prodi('55201');
    $b = prodi('57201');
    $isi = fn ($m, array $v) => Tracer::withoutDataScope()->create($v + ['mahasiswa_id' => $m->id, 'prodi_id' => $m->prodi_id, 'user_id' => $m->user_id]);
    $isi(alumni('3301', $a->id), ['status' => 'bekerja', 'waktu_tunggu' => 2, 'kesesuaian' => 5, 'instansi' => 'PT A', 'jenis_instansi' => 'swasta']);
    $isi(alumni('3302', $a->id), ['status' => 'wiraswasta', 'waktu_tunggu' => 10, 'kesesuaian' => 2, 'instansi' => 'Usaha B', 'jenis_instansi' => 'sendiri']);
    $isi(alumni('3303', $a->id), ['status' => 'mencari_kerja']);
    alumni('3304', $a->id); // not answered
    $isi(alumni('3305', $b->id, '2025-08-01'), ['status' => 'studi_lanjut', 'instansi' => 'UI']);

    $r = app(Rekap::class)->hitung($a->id);
    expect($r['alumni'])->toBe(4)->and($r['responden'])->toBe(3)->and($r['respon_rate'])->toBe(75.0)->and($r['terserap'])->toBe(66.7)
        ->and($r['tunggu_rata'])->toBe(6.0)->and($r['tunggu_6'])->toBe(50.0)->and($r['sesuai'])->toBe(50.0);
    expect(app(Rekap::class)->hitung(null, 2025)['alumni'])->toBe(1);

    $baak = siakadUser('baak');
    $this->actingAs($baak)->get(route('dk.siakad.admin.tracer.alumni'))->assertOk()->assertSee('Alumni &amp; tracer study', false);
    Livewire::actingAs($baak)->test(TracerRekap::class)->assertSee('80,0%')->assertSee('4 dari 5 lulusan'); // all programs
    Livewire::actingAs($baak)->test(AlumniTable::class)->assertSee('3304')->assertSee('PT A');
});

it('keeps the graduate list within the program scope', function () {
    $a = prodi('55201');
    $b = prodi('57201');
    alumni('3401', $a->id);
    alumni('3402', $b->id);
    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$a->id]]);
    Livewire::actingAs($kaprodi)->test(AlumniTable::class)->assertSee('3401')->assertDontSee('3402');
    Livewire::actingAs($kaprodi)->test(TracerRekap::class)->assertSee('0 dari 1 lulusan');
    $this->actingAs(siakadUser('mahasiswa'))->get(route('dk.siakad.admin.tracer.alumni'))->assertForbidden();
});

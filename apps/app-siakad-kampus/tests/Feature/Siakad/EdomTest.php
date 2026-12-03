<?php

use App\Siakad\Akademik\Skala;
use App\Siakad\Edom\Livewire\EdomHasil;
use App\Siakad\Edom\Livewire\EdomIsi;
use App\Siakad\Edom\Models\Pertanyaan;
use App\Siakad\Krs\KrsService;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Dosen;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => app()->setLocale('id'));

/** @return array<string, mixed> one class with two lecturers and three students with an approved KRS */
function edomDunia(): array
{
    $prodi = prodi('55201');
    $semester = krsSemester();
    $kelas = kelas(mk($prodi, 'IF101', 3), $semester);
    $d1 = Dosen::create(['nama' => 'Ani Dosen', 'nidn' => '0401', 'prodi_id' => $prodi->id]);
    $d2 = Dosen::create(['nama' => 'Budi Dosen', 'nidn' => '0402', 'prodi_id' => $prodi->id]);
    $kelas->dosen()->attach([$d1->id => ['rencana_pertemuan' => 16], $d2->id => ['rencana_pertemuan' => 16]]);
    $mhs = [];
    foreach (['2501', '2502', '2503'] as $nim) {
        $m = mahasiswa($nim, $prodi->id);
        $krs = app(KrsService::class)->forMahasiswa($m, $semester);
        app(KrsService::class)->add($krs, $kelas);
        $krs->forceFill(['status' => Krs::DISETUJUI])->save();
        $mhs[] = ['m' => $m, 'user' => akunUntuk($m)];
    }
    settings()->set('akademik.edom.aktif', true);

    return compact('prodi', 'semester', 'kelas', 'd1', 'd2', 'mhs');
}

/** @return array<int, string> every active question rated $skor */
function edomJawaban(int $skor): array
{
    return Pertanyaan::query()->aktif()->pluck('id')->mapWithKeys(fn ($id) => [$id => (string) $skor])->all();
}

it('lets a student rate each lecturer of their classes once, anonymously', function () {
    $w = edomDunia();
    $u = $w['mhs'][0]['user'];
    $pair = $w['kelas']->id.'-'.$w['d1']->id;

    $this->actingAs($u)->get(route('dk.siakad.admin.edom.isi'))->assertOk()->assertSee('Ani Dosen')->assertSee('Budi Dosen');

    $c = Livewire::actingAs($u)->test(EdomIsi::class)->call('buka', $pair)
        ->set('jawaban', array_slice(edomJawaban(4), 1, null, true))->call('kirim');
    $c->assertHasErrors(); // one question left unanswered
    $c->set('jawaban', edomJawaban(4))->set('saran', 'Contoh lebih banyak')->call('kirim')->assertHasNoErrors();

    expect(DB::table('sia_edom_isi')->where('mahasiswa_id', $w['mhs'][0]['m']->id)->count())->toBe(1);
    $respon = DB::table('sia_edom_respon')->sole();
    expect((array) $respon)->not->toHaveKey('mahasiswa_id')->and($respon->saran)->toBe('Contoh lebih banyak');

    // A second answer for the same lecturer is refused.
    Livewire::actingAs($u)->test(EdomIsi::class)->call('buka', $pair)->set('jawaban', edomJawaban(1))->call('kirim')->assertHasErrors('jawaban');
    // A class the student does not take is refused.
    $lain = kelas(mk($w['prodi'], 'IF102'), $w['semester'], 'B');
    $lain->dosen()->attach($w['d1']->id, ['rencana_pertemuan' => 16]);
    Livewire::actingAs($u)->test(EdomIsi::class)->call('buka', $lain->id.'-'.$w['d1']->id)->set('jawaban', edomJawaban(5))->call('kirim')->assertHasErrors('jawaban');
    expect(DB::table('sia_edom_respon')->count())->toBe(1);

    settings()->set('akademik.edom.aktif', false);
    Livewire::actingAs($u)->test(EdomIsi::class)->call('buka', $w['kelas']->id.'-'.$w['d2']->id)->set('jawaban', edomJawaban(5))->call('kirim')->assertHasErrors('jawaban');
    $this->actingAs(siakadUser('baak'))->get(route('dk.siakad.admin.edom.isi'))->assertForbidden();
});

it('shows results only with enough respondents, lecturers only their own, staff within scope', function () {
    $w = edomDunia();
    settings()->set('akademik.edom.minimal_responden', 2);
    foreach ([[0, 5], [1, 3]] as [$i, $skor]) {
        Livewire::actingAs($w['mhs'][$i]['user'])->test(EdomIsi::class)->call('buka', $w['kelas']->id.'-'.$w['d1']->id)
            ->set('jawaban', edomJawaban($skor))->call('kirim')->assertHasNoErrors();
    }
    Livewire::actingAs($w['mhs'][0]['user'])->test(EdomIsi::class)->call('buka', $w['kelas']->id.'-'.$w['d2']->id)
        ->set('jawaban', edomJawaban(2))->call('kirim')->assertHasNoErrors();

    $ani = akunUntuk($w['d1']);
    $budi = akunUntuk($w['d2']);
    Livewire::actingAs($ani)->test(EdomHasil::class)->assertSee('4.00')->assertSee('2 / 3')->assertDontSee('Budi Dosen');
    Livewire::actingAs($budi)->test(EdomHasil::class)->assertSee('1 / 3')->assertDontSee('2.00'); // one respondent: hidden

    $baak = siakadUser('baak');
    Livewire::actingAs($baak)->test(EdomHasil::class)->assertSee('Ani Dosen')->assertSee('Budi Dosen');
    $kaprodiLain = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodiLain, 'kaprodi', ['prodi' => [prodi('57201')->id]]);
    Livewire::actingAs($kaprodiLain)->test(EdomHasil::class)->assertDontSee('Ani Dosen');
    Livewire::actingAs($w['mhs'][2]['user'])->test(EdomHasil::class)->assertForbidden();
});

it('hides the active term grades until the questionnaires are done when required', function () {
    $w = edomDunia();
    $u = $w['mhs'][0]['user'];
    $w['kelas']->forceFill(['nilai_dikunci_at' => now()])->save();
    DB::table('sia_krs_detail')->update(['nilai_huruf' => 'A', 'bobot' => Skala::untuk($w['prodi']->id)->bobot('A')]);
    settings()->set('akademik.edom.wajib_khs', true);

    $this->actingAs($u)->get(route('dk.siakad.admin.khs'))->assertOk()->assertSee('data-siakad-edom-required', false)->assertDontSee('4.00');
    $this->actingAs($u)->get(route('dk.siakad.admin.transkrip'))->assertOk()->assertSee('data-siakad-edom-required', false)->assertDontSee('IF101');

    foreach ([$w['d1'], $w['d2']] as $d) {
        Livewire::actingAs($u)->test(EdomIsi::class)->call('buka', $w['kelas']->id.'-'.$d->id)->set('jawaban', edomJawaban(4))->call('kirim')->assertHasNoErrors();
    }
    $this->actingAs($u)->get(route('dk.siakad.admin.khs'))->assertOk()->assertDontSee('data-siakad-edom-required', false)->assertSee('4.00');
    $this->actingAs($u)->get(route('dk.siakad.admin.transkrip'))->assertOk()->assertSee('IF101');
});

it('lets staff manage the questions', function () {
    $this->actingAs(siakadUser('baak'))->get(route('dk.siakad.admin.edom.pertanyaan'))->assertOk()->assertSee('Materi disampaikan dengan jelas');
    $this->actingAs(siakadUser('dosen'))->get(route('dk.siakad.admin.edom.pertanyaan'))->assertForbidden();
});

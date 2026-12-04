<?php

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Akademik\Skala;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Wisuda\Livewire\IjazahForm;
use App\Siakad\Wisuda\Livewire\KeputusanForm;
use App\Siakad\Wisuda\Livewire\PeriodeForm;
use App\Siakad\Wisuda\Livewire\PesertaTable;
use App\Siakad\Wisuda\Livewire\WisudaSaya;
use App\Siakad\Wisuda\Livewire\YudisiumForm;
use App\Siakad\Wisuda\Models\Periode;
use App\Siakad\Wisuda\Models\Peserta;
use App\Siakad\Wisuda\Wisuda;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => app()->setLocale('id'));

/** Student with published grades: $huruf per 3-credit course. */
function lulusan(string $nim, array $huruf, ?int $prodiId = null): Mahasiswa
{
    $prodi = $prodiId ?? prodi('55201')->id;
    Prodi::withoutDataScope()->whereKey($prodi)->update(['sks_lulus' => 6]);
    $m = mahasiswa($nim, $prodi, ['status' => 'aktif']);
    akunUntuk($m);
    $m->refresh();
    $s = Semester::query()->first() ?? semester();
    $krs = Krs::withoutDataScope()->create(['mahasiswa_id' => $m->id, 'semester_id' => $s->id, 'prodi_id' => $prodi, 'user_id' => $m->user_id, 'status' => Krs::DISETUJUI, 'batas_sks' => 24]);
    foreach ($huruf as $i => $h) {
        $mk = mk(Prodi::withoutDataScope()->find($prodi), $nim.'K'.$i, 3);
        $kelas = kelas($mk, $s, 'W'.$mk->id);
        $kelas->forceFill(['nilai_dikunci_at' => now()])->save();
        $krs->detail()->create(['kelas_id' => $kelas->id, 'mata_kuliah_id' => $mk->id, 'sks' => 3, 'nilai_huruf' => $h, 'bobot' => Skala::untuk($prodi)->bobot($h)]);
    }

    return $m;
}

function periodeBuka(array $attributes = []): Periode
{
    return Periode::create($attributes + ['nama' => 'Wisuda I 2027', 'tanggal' => now()->addMonths(2), 'tempat' => 'Aula', 'daftar_mulai' => now()->subDay(), 'daftar_selesai' => now()->addMonth(), 'aktif' => true]);
}

it('computes the predicate from the GPA', function () {
    expect(Wisuda::predikat(3.51))->toBe('dengan_pujian')->and(Wisuda::predikat(3.50))->toBe('sangat_memuaskan')
        ->and(Wisuda::predikat(3.01))->toBe('sangat_memuaskan')->and(Wisuda::predikat(3.00))->toBe('memuaskan')
        ->and(Wisuda::predikat(2.76))->toBe('memuaskan')->and(Wisuda::predikat(2.75))->toBeNull()->and(Wisuda::predikat(null))->toBeNull();
});

it('lets an eligible student register for the open period and shows the requirements', function () {
    $m = lulusan('2101', ['A', 'A']);
    $user = $m->user;
    periodeBuka();

    $this->actingAs($user)->get(route('dk.siakad.admin.wisuda.saya'))->assertOk()->assertSee('Syarat kelulusan')->assertSee('Wisuda I 2027');
    Livewire::actingAs($user)->test(WisudaSaya::class)->set('judul', 'pendek')->call('daftar')->assertHasErrors('judul');
    Livewire::actingAs($user)->test(WisudaSaya::class)->set('judul', 'Sistem Informasi Akademik Berbasis Web')->call('daftar')->assertHasNoErrors();

    $p = Peserta::withoutDataScope()->sole();
    expect($p->status)->toBe(Peserta::DIAJUKAN)->and((float) $p->ipk)->toBe(4.0)->and($p->sks)->toBe(6)->and($p->predikat)->toBe('dengan_pujian')
        ->and($p->prodi_id)->toBe($m->prodi_id)->and($p->user_id)->toBe($user->id);
    // Only once.
    expect(fn () => app(Wisuda::class)->daftar($m, Periode::query()->sole(), 'Judul lain yang cukup panjang'))->toThrow(ValidationException::class);
    $this->actingAs(siakadUser('dosen'))->get(route('dk.siakad.admin.wisuda.saya'))->assertForbidden();
});

it('refuses students who do not meet the requirements', function () {
    $sedikit = lulusan('2201', ['A']); // 3 credits < 6
    $pid = $sedikit->prodi_id;
    $rendah = lulusan('2202', ['D', 'D'], $pid); // GPA 1.00, credits not passed
    $berutang = lulusan('2203', ['B', 'B'], $pid);
    Tagihan::withoutDataScope()->create(['mahasiswa_id' => $berutang->id, 'prodi_id' => $berutang->prodi_id, 'user_id' => $berutang->user_id, 'jenis' => 'lainnya', 'subtotal' => 100000, 'total' => 100000]);
    $periode = periodeBuka();
    $w = app(Wisuda::class);

    expect($w->syarat($sedikit)['sks']['ok'])->toBeFalse()->and($w->syarat($rendah)['ipk']['ok'])->toBeFalse()
        ->and($w->syarat($berutang)['tagihan']['ok'])->toBeFalse()->and($w->syarat($berutang)['ipk']['ok'])->toBeTrue();
    foreach ([$sedikit, $rendah, $berutang] as $m) {
        Livewire::actingAs($m->user)->test(WisudaSaya::class)->assertSee('Syarat kelulusan belum terpenuhi');
        expect(fn () => $w->daftar($m, $periode, 'Judul tugas akhir yang panjang'))->toThrow(ValidationException::class);
    }
    settings()->set('akademik.wisuda.wajib_lunas', false);
    expect($w->memenuhi($berutang))->toBeTrue();

    $periode->update(['aktif' => false]);
    Livewire::actingAs($berutang->user)->test(WisudaSaya::class)->assertSee('Pendaftaran wisuda sedang ditutup');
});

it('lets staff approve or refuse, then yudisium graduates approved participants in scope', function () {
    $a = lulusan('2301', ['A', 'B']);
    $b = lulusan('2302', ['B', 'B'], $a->prodi_id);
    $c = lulusan('2303', ['A', 'A'], $a->prodi_id);
    $periode = periodeBuka();
    $w = app(Wisuda::class);
    $pa = $w->daftar($a, $periode, 'Judul A yang cukup panjang');
    $pb = $w->daftar($b, $periode, 'Judul B yang cukup panjang');
    $pc = $w->daftar($c, $periode, 'Judul C yang cukup panjang');
    $baak = siakadUser('baak');

    $this->actingAs($baak)->get(route('dk.siakad.admin.wisuda'))->assertOk()->assertSee('Wisuda &amp; yudisium', false);
    Livewire::actingAs($baak)->test(PesertaTable::class)->assertSee('2301')->assertSee('Judul B yang cukup panjang');

    Livewire::actingAs($baak)->test(KeputusanForm::class)->call('open', ['id' => $pa->id])->assertSet('data.status', 'disetujui')->call('submit')->assertHasNoErrors();
    Livewire::actingAs($baak)->test(KeputusanForm::class)->call('open', ['id' => $pb->id])->set('data.status', 'ditolak')->set('data.catatan', 'Berkas belum lengkap')->call('submit');
    expect($pa->fresh()->status)->toBe('disetujui')->and($pb->fresh()->status)->toBe('ditolak')->and($pb->fresh()->catatan)->toBe('Berkas belum lengkap');
    Livewire::actingAs($b->user)->test(WisudaSaya::class)->assertSee('Berkas belum lengkap')->assertSee('Ditolak');

    // A refused student may apply again in the same period.
    $w->daftar($b->fresh(), $periode, 'Judul B revisi yang cukup panjang');
    expect($pb->fresh()->status)->toBe('diajukan')->and($pb->fresh()->catatan)->toBeNull();

    Livewire::actingAs($baak)->test(YudisiumForm::class)->set('data.periode_id', (string) $periode->id)->set('data.nomor_sk', 'SK/001/2027')
        ->set('data.tanggal', '2027-01-20')->call('submit')->assertHasNoErrors();
    $pa->refresh();
    $a->refresh();
    expect($pa->nomor_sk)->toBe('SK/001/2027')->and($pa->tanggal_yudisium->toDateString())->toBe('2027-01-20')->and($pa->predikat)->toBe('sangat_memuaskan')
        ->and($a->status)->toBe('lulus')->and($a->nomor_sk_yudisium)->toBe('SK/001/2027')->and($a->tanggal_lulus->toDateString())->toBe('2027-01-20')
        ->and($pb->fresh()->tanggal_yudisium)->toBeNull()->and($pc->fresh()->tanggal_yudisium)->toBeNull(); // only approved ones
    expect($a->riwayatStatus()->latest('id')->value('keterangan'))->toContain('SK/001/2027');

    // Graduated participants are frozen.
    Livewire::actingAs($baak)->test(KeputusanForm::class)->call('open', ['id' => $pa->id])->set('data.status', 'ditolak')->call('submit')->assertHasErrors('data.status');
    Livewire::actingAs($a->user)->test(WisudaSaya::class)->assertSee('Lulus (yudisium)')->assertSee('SK/001/2027');

    $this->actingAs($baak)->get(route('dk.siakad.admin.wisuda.cetak', $periode->id))->assertOk()->assertSee('2301')->assertSee('Sangat memuaskan')->assertDontSee('2302');
});

it('keeps participants within the program scope and manages periods', function () {
    $a = lulusan('2401', ['A', 'A']);
    $lain = prodi('57201');
    $periode = periodeBuka();
    $p = app(Wisuda::class)->daftar($a, $periode, 'Judul yang cukup panjang');

    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$lain->id]]);
    Livewire::actingAs($kaprodi)->test(PesertaTable::class)->assertDontSee('2401');
    Livewire::actingAs($kaprodi)->test(KeputusanForm::class)->call('open', ['id' => $p->id])->assertForbidden(); // view only
    $this->actingAs(siakadUser('mahasiswa'))->get(route('dk.siakad.admin.wisuda'))->assertForbidden();

    $baak = siakadUser('baak');
    $this->actingAs($baak)->get(route('dk.siakad.admin.wisuda.periode'))->assertOk()->assertSee('Periode wisuda');
    Livewire::actingAs($baak)->test(PeriodeForm::class)->set('data.nama', 'Wisuda II')->set('data.daftar_mulai', '2027-06-01')
        ->set('data.daftar_selesai', '2027-05-01')->call('submit')->assertHasErrors('data.daftar_selesai');
    Livewire::actingAs($baak)->test(PeriodeForm::class)->set('data.nama', 'Wisuda II')->set('data.daftar_mulai', '2027-06-01')
        ->set('data.daftar_selesai', '2027-07-01')->call('submit')->assertHasNoErrors();
    expect(Periode::query()->where('nama', 'Wisuda II')->sole()->deletionBlocker())->toBeNull()->and($periode->deletionBlocker())->not->toBeNull();
});

it('records diploma numbers for graduates and prints diplomas', function () {
    $a = lulusan('2501', ['A', 'A']);
    $b = lulusan('2502', ['B', 'B'], $a->prodi_id);
    $periode = periodeBuka();
    $w = app(Wisuda::class);
    $pa = $w->daftar($a, $periode, 'Judul A yang cukup panjang');
    $pb = $w->daftar($b, $periode, 'Judul B yang cukup panjang');
    $baak = siakadUser('baak');

    Livewire::actingAs($baak)->test(IjazahForm::class)->call('open', ['id' => $pa->id])->assertNotFound(); // not graduated yet
    $this->actingAs($baak)->get(route('dk.siakad.admin.wisuda.ijazah', $pa->id))->assertNotFound();

    $w->putuskan($pa, Peserta::DISETUJUI);
    $w->putuskan($pb, Peserta::DISETUJUI);
    $w->yudisium($periode, 'SK/9/2027', Carbon::parse('2027-01-20'));
    settings()->set('kampus.ijazah.kota', 'Bandung');
    settings()->set('kampus.ijazah.ttd1_nama', 'Prof. Rektor');

    Livewire::actingAs($baak)->test(IjazahForm::class)->call('open', ['id' => $pa->id])
        ->set('data.nomor_ijazah', '552012027000001')->call('submit')->assertHasNoErrors();
    Livewire::actingAs($baak)->test(IjazahForm::class)->call('open', ['id' => $pb->id])
        ->set('data.nomor_ijazah', '552012027000001')->call('submit')->assertHasErrors('data.nomor_ijazah'); // unique
    expect($a->fresh()->nomor_ijazah)->toBe('552012027000001');

    $this->actingAs($baak)->get(route('dk.siakad.admin.wisuda.ijazah', $pa->id))->assertOk()
        ->assertSee('552012027000001')->assertSee($a->nama)->assertSee('Bandung, 20 Januari 2027')->assertSee('Prof. Rektor')->assertSee('Dengan pujian');
    $this->actingAs($baak)->get(route('dk.siakad.admin.wisuda.ijazah.periode', $periode->id))->assertOk()
        ->assertSee('data-siakad-ijazah="2501"', false)->assertSee('data-siakad-ijazah="2502"', false);
    $this->actingAs(siakadUser('mahasiswa'))->get(route('dk.siakad.admin.wisuda.ijazah', $pa->id))->assertForbidden();
});

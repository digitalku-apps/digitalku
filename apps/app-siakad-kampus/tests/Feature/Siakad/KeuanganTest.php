<?php

use App\Models\User;
use App\Siakad\Keuangan\Akses;
use App\Siakad\Keuangan\Kasir;
use App\Siakad\Keuangan\KeuanganException;
use App\Siakad\Keuangan\KrsLunas;
use App\Siakad\Keuangan\Livewire\DispensasiForm;
use App\Siakad\Keuangan\Livewire\MahasiswaKeuanganForm;
use App\Siakad\Keuangan\Livewire\TagihanDetail;
use App\Siakad\Keuangan\Livewire\TagihanManual;
use App\Siakad\Keuangan\Livewire\TagihanMassal;
use App\Siakad\Keuangan\Models\Dispensasi;
use App\Siakad\Keuangan\Models\Pembayaran;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Keuangan\Models\Tarif;
use App\Siakad\Keuangan\Penagihan;
use App\Siakad\Krs\KrsException;
use App\Siakad\Krs\KrsService;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Access\Scopes\DataScopes;
use Digitalku\Modules\Payment\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(RefreshDatabase::class);

function tagihanUntuk(Mahasiswa $m, float $total = 5000000, ?int $semesterId = null): Tagihan
{
    $t = Tagihan::withoutDataScope()->create(['mahasiswa_id' => $m->id, 'prodi_id' => $m->prodi_id, 'user_id' => $m->user_id,
        'semester_id' => $semesterId, 'jenis' => 'ukt', 'subtotal' => $total, 'total' => $total]);
    $t->items()->create(['nama' => 'UKT', 'nominal' => $total]);

    return $t->fresh();
}

function keuanganUser(?int $prodiId = null): User
{
    $u = siakadUser('keuangan');
    if ($prodiId !== null) {
        app(DataScopes::class)->set($u, 'keuangan', ['prodi' => [$prodiId]]);
    }

    return $u;
}

/** @return array<string, mixed> */
function keuanganDunia(): array
{
    $p1 = prodi('55201');
    $p2 = prodi('55202');
    $a = mahasiswa('2025000001', $p1->id);
    $b = mahasiswa('2025000002', $p1->id);
    $c = mahasiswa('2025000003', $p2->id);
    $aUser = akunUntuk($a);
    $bUser = akunUntuk($b);
    akunUntuk($c);

    return compact('p1', 'p2', 'aUser', 'bUser') + ['a' => $a->fresh(), 'b' => $b->fresh(), 'c' => $c->fresh()];
}

it('numbers bills and derives status from accepted payments (instalments)', function () {
    $w = keuanganDunia();
    $t = tagihanUntuk($w['a'], 3000000);
    expect($t->nomor)->toMatch('/^TG\d{4}\d{6}$/')->and($t->status)->toBe(Tagihan::BELUM);

    $pay = fn (float $n, string $status) => Pembayaran::withoutDataScope()->create(['tagihan_id' => $t->id, 'prodi_id' => $t->prodi_id, 'user_id' => $t->user_id,
        'jumlah' => $n, 'metode' => 'tunai', 'tanggal' => now(), 'status' => $status]);
    $pay(1000000, Pembayaran::DITERIMA);
    $pay(500000, Pembayaran::MENUNGGU);
    $t->hitungUlang();
    expect($t->status)->toBe(Tagihan::SEBAGIAN)->and((float) $t->dibayar)->toBe(1000000.0)->and($t->sisa())->toBe(2000000.0);
    $pay(2000000, Pembayaran::DITERIMA);
    $t->hitungUlang();
    expect($t->status)->toBe(Tagihan::LUNAS)->and($t->terbuka())->toBeFalse();
});

it('limits finance data to the owner student and staff within program scope', function () {
    $w = keuanganDunia();
    $akses = app(Akses::class);
    $ta = tagihanUntuk($w['a']);
    $tb = tagihanUntuk($w['b']);
    $tc = tagihanUntuk($w['c']);
    $pa = Pembayaran::withoutDataScope()->create(['tagihan_id' => $ta->id, 'prodi_id' => $ta->prodi_id, 'user_id' => $ta->user_id, 'jumlah' => 100, 'metode' => 'transfer', 'tanggal' => now()]);
    $pc = Pembayaran::withoutDataScope()->create(['tagihan_id' => $tc->id, 'prodi_id' => $tc->prodi_id, 'user_id' => $tc->user_id, 'jumlah' => 100, 'metode' => 'transfer', 'tanggal' => now()]);
    $tarif2 = Tarif::withoutDataScope()->create(['prodi_id' => $w['p2']->id, 'jenis' => 'ukt', 'nama' => 'UKT', 'nominal' => 1]);

    // Student: own bill only; may upload but never verify / record / manage.
    expect($akses->canViewTagihan($w['aUser'], $ta))->toBeTrue()
        ->and($akses->canUpload($w['aUser'], $ta))->toBeTrue()
        ->and($akses->canViewTagihan($w['aUser'], $tb))->toBeFalse()
        ->and($akses->canUpload($w['aUser'], $tb))->toBeFalse()
        ->and($akses->canViewPembayaran($w['aUser'], $pc))->toBeFalse()
        ->and($akses->canVerify($w['aUser'], $pa))->toBeFalse()
        ->and($akses->canRecord($w['aUser'], $ta))->toBeFalse()
        ->and($akses->canBill($w['aUser'], $w['a']))->toBeFalse();
    // The global data scope also hides other students' bills from a self-scoped student.
    $this->actingAs($w['aUser']);
    expect(Tagihan::query()->pluck('id')->all())->toBe([$ta->id]);

    // Finance staff of program 1: program 1 only.
    $k1 = keuanganUser($w['p1']->id);
    expect($akses->canManageTagihan($k1, $ta))->toBeTrue()
        ->and($akses->canVerify($k1, $pa))->toBeTrue()
        ->and($akses->canBill($k1, $w['b']))->toBeTrue()
        ->and($akses->canViewTagihan($k1, $tc))->toBeFalse()
        ->and($akses->canVerify($k1, $pc))->toBeFalse()
        ->and($akses->canBill($k1, $w['c']))->toBeFalse()
        ->and($akses->canManageTarif($k1, $tarif2))->toBeFalse()
        ->and($akses->canManageDispensasi($k1, $w['c']))->toBeFalse()
        ->and($akses->canUpload($k1, $ta))->toBeFalse();
    // Finance staff without a scope restriction: everything.
    $kAll = keuanganUser();
    expect($akses->canVerify($kAll, $pc))->toBeTrue()->and($akses->canManageTarif($kAll, $tarif2))->toBeTrue();

    // BAAK / kaprodi look only; lecturers see nothing.
    $baak = siakadUser('baak');
    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$w['p1']->id]]);
    $dosen = akunUntuk(Dosen::create(['nama' => 'D', 'nidn' => '0409', 'prodi_id' => $w['p1']->id]));
    expect($akses->canViewTagihan($baak, $tc))->toBeTrue()
        ->and($akses->canManageTagihan($baak, $tc))->toBeFalse()
        ->and($akses->canVerify($baak, $pc))->toBeFalse()
        ->and($akses->canBill($baak, $w['a']))->toBeFalse()
        ->and($akses->canViewTagihan($kaprodi, $ta))->toBeTrue()
        ->and($akses->canViewTagihan($kaprodi, $tc))->toBeFalse()
        ->and($akses->canVerify($kaprodi, $pa))->toBeFalse()
        ->and($akses->canViewTagihan($dosen, $ta))->toBeFalse()
        ->and($akses->canManageDispensasi($dosen, $w['a']))->toBeFalse();

    // Paid / cancelled bills take no more payments.
    $ta->forceFill(['status' => Tagihan::BATAL])->save();
    expect($akses->canUpload($w['aUser'], $ta))->toBeFalse()->and($akses->canRecord($k1, $ta))->toBeFalse();
});

it('treats a dispensation as valid until the end of its last day', function () {
    $w = keuanganDunia();
    $d = Dispensasi::withoutDataScope()->create(['mahasiswa_id' => $w['a']->id, 'semester_id' => semester()->id, 'prodi_id' => $w['p1']->id,
        'user_id' => $w['a']->user_id, 'alasan' => 'Menunggu beasiswa', 'berlaku_sampai' => today()]);
    expect($d->berlaku())->toBeTrue();
    $d->update(['berlaku_sampai' => today()->subDay()]);
    expect($d->fresh()->berlaku())->toBeFalse();
});

it('bills a term in bulk after a preview: most specific rate, discounts, no duplicates, scope', function () {
    $w = keuanganDunia();
    $s = semester();
    $w['a']->forceFill(['kelompok_ukt' => 'III'])->save();
    $w['b']->forceFill(['potongan_jenis' => 'persen', 'potongan_nilai' => 50, 'potongan_keterangan' => 'Beasiswa Prestasi'])->save();
    Tarif::withoutDataScope()->create(['prodi_id' => $w['p1']->id, 'jenis' => 'ukt', 'nama' => 'UKT umum', 'nominal' => 4000000]);
    Tarif::withoutDataScope()->create(['prodi_id' => $w['p1']->id, 'angkatan' => 2025, 'kelompok_ukt' => 'III', 'jenis' => 'ukt', 'nama' => 'UKT III 2025', 'nominal' => 3000000]);
    Tarif::withoutDataScope()->create(['prodi_id' => $w['p2']->id, 'jenis' => 'ukt', 'nama' => 'UKT', 'nominal' => 5000000]);
    $pen = app(Penagihan::class);

    $k1 = keuanganUser($w['p1']->id);
    $preview = $pen->pratinjau($s, 'ukt', $k1);
    expect($preview->map(fn ($r) => [$r['mahasiswa']->nim, $r['total']])->all())->toBe([['2025000001', 3000000.0], ['2025000002', 2000000.0]]); // c (other program) left out
    expect(Tagihan::withoutDataScope()->count())->toBe(0); // preview writes nothing

    expect($pen->buatMassal($s, 'ukt', today()->addMonth(), $k1))->toBe(2)
        ->and($pen->buatMassal($s, 'ukt', today()->addMonth(), $k1))->toBe(0); // no duplicates
    $tb = Tagihan::withoutDataScope()->where('mahasiswa_id', $w['b']->id)->sole();
    expect([(float) $tb->subtotal, (float) $tb->potongan, (float) $tb->total])->toBe([4000000.0, 2000000.0, 2000000.0])
        ->and($tb->items()->pluck('nama')->all())->toBe(['UKT umum', 'Beasiswa Prestasi'])
        ->and($tb->user_id)->toBe($w['b']->user_id)
        ->and(DB::table('dk_audit_log')->where('event', 'siakad.tagihan.bulk')->exists())->toBeTrue();
});

it('creates manual bills and cancels only unpaid ones with a reason', function () {
    $w = keuanganDunia();
    $k1 = keuanganUser($w['p1']->id);
    $pen = app(Penagihan::class);

    expect(fn () => $pen->buatManual($w['a'], null, 'praktikum', [['nama' => '', 'nominal' => 5]], false, null, null, $k1))->toThrow(KeuanganException::class);
    $t = $pen->buatManual($w['a'], null, 'praktikum', [['nama' => 'Lab jaringan', 'nominal' => '250000'], ['nama' => 'Modul', 'nominal' => 50000]], false, today()->addWeek(), 'Semester ganjil', $k1);
    expect((float) $t->total)->toBe(300000.0)->and($t->items()->count())->toBe(2);
    expect(fn () => $pen->buatManual($w['c'], null, 'lain', [['nama' => 'X', 'nominal' => 1]], false, null, null, $k1))->toThrow(HttpException::class); // other program

    expect(fn () => $pen->batal($t, '  ', $k1))->toThrow(KeuanganException::class);
    app(Kasir::class)->catatTunai($t, $k1, 100000, null, null);
    expect(fn () => $pen->batal($t->fresh(), 'Salah input', $k1))->toThrow(KeuanganException::class, __('siakad::siakad.keuangan.err.has_payments'));
    $t2 = $pen->buatManual($w['a'], null, 'lain', [['nama' => 'Denda', 'nominal' => 10000]], false, null, null, $k1);
    $pen->batal($t2, 'Salah input', $k1);
    expect($t2->fresh()->status)->toBe(Tagihan::BATAL);
});

it('takes transfer proofs, accepts or rejects them with a reason, records cash instalments and prints receipts', function () {
    Storage::fake('local');
    $w = keuanganDunia();
    $k1 = keuanganUser($w['p1']->id);
    $kasir = app(Kasir::class);
    $t = tagihanUntuk($w['a'], 3000000);

    // Student uploads a proof (instalment); cannot claim more than what is still owed.
    $proof = UploadedFile::fake()->image('bukti.jpg');
    expect(fn () => $kasir->unggah($t, $w['aUser'], 3500000, $proof, null, null))->toThrow(KeuanganException::class);
    $p1 = $kasir->unggah($t, $w['aUser'], 1000000, $proof, null, 'Cicilan 1');
    Storage::disk('local')->assertExists($p1->bukti_path);
    expect($p1->status)->toBe(Pembayaran::MENUNGGU)->and($t->fresh()->status)->toBe(Tagihan::BELUM);
    expect(fn () => $kasir->unggah($t, $w['bUser'], 1, UploadedFile::fake()->image('x.jpg'), null, null))->toThrow(HttpException::class);

    // Proof visible to the owner and finance staff, not to another student.
    $this->actingAs($w['aUser'])->get(route('dk.siakad.admin.keuangan.bukti', $p1->id))->assertOk();
    $this->actingAs($w['bUser'])->get(route('dk.siakad.admin.keuangan.bukti', $p1->id))->assertForbidden();
    $this->actingAs($k1)->get(route('dk.siakad.admin.keuangan.bukti', $p1->id))->assertOk();

    // Reject needs a reason; the student then uploads again.
    expect(fn () => $kasir->tolak($p1, $k1, ''))->toThrow(KeuanganException::class);
    $kasir->tolak($p1, $k1, 'Bukti tidak terbaca');
    expect($p1->fresh()->status)->toBe(Pembayaran::DITOLAK)->and($p1->fresh()->alasan_tolak)->toBe('Bukti tidak terbaca');
    $p2 = $kasir->unggah($t->fresh(), $w['aUser'], 1000000, UploadedFile::fake()->image('b2.jpg'), null, null);
    expect(fn () => $kasir->terima($p2, $w['aUser']))->toThrow(HttpException::class); // student cannot accept
    $kasir->terima($p2, $k1);
    expect($p2->fresh()->nomor)->toMatch('/^KW\d{10}$/')->and($t->fresh()->status)->toBe(Tagihan::SEBAGIAN);

    // Cash for the rest → paid off; receipt printable for owner and staff only.
    $cash = $kasir->catatTunai($t->fresh(), $k1, 2000000, null, 'Lunas di loket');
    expect($t->fresh()->status)->toBe(Tagihan::LUNAS)->and((float) $t->fresh()->dibayar)->toBe(3000000.0);
    $this->actingAs($w['aUser'])->get(route('dk.siakad.admin.keuangan.kuitansi', $cash->id))->assertOk()->assertSee($cash->nomor)->assertSee('Rp 2.000.000');
    $this->actingAs($w['bUser'])->get(route('dk.siakad.admin.keuangan.kuitansi', $cash->id))->assertForbidden();
    $this->actingAs(keuanganUser($w['p2']->id))->get(route('dk.siakad.admin.keuangan.kuitansi', $cash->id))->assertForbidden();
    $this->actingAs($w['aUser'])->get(route('dk.siakad.admin.keuangan.kuitansi', $p1->id))->assertNotFound(); // rejected → no receipt
    expect(fn () => $kasir->catatTunai($t->fresh(), $k1, 1, null, null))->toThrow(HttpException::class); // paid off

    expect(DB::table('dk_audit_log')->whereIn('event', ['siakad.pembayaran.uploaded', 'siakad.pembayaran.rejected', 'siakad.pembayaran.accepted', 'siakad.pembayaran.cash'])->distinct()->count('event'))->toBe(4);
});

it('blocks KRS submission until the term tuition is paid, when the setting is on, or a dispensation is valid', function () {
    $w = keuanganDunia();
    $s = krsSemester();
    $service = app(KrsService::class);
    $krs = $service->forMahasiswa($w['a'], $s);
    $service->add($krs, kelas(mk($w['p1'], 'IF101', 3), $s));
    $t = tagihanUntuk($w['a'], 2000000, $s->id);

    // Off by default (spec: optional) → no block.
    expect(KrsLunas::aktif())->toBeFalse();
    settings()->set('akademik.krs.syarat_lunas', true);
    expect(fn () => $service->submit($krs->fresh()))->toThrow(KrsException::class, 'Rp 2.000.000');

    // Valid dispensation → allowed; expired → blocked again.
    $d = Dispensasi::withoutDataScope()->create(['mahasiswa_id' => $w['a']->id, 'semester_id' => $s->id, 'prodi_id' => $w['p1']->id, 'user_id' => $w['a']->user_id,
        'alasan' => 'Menunggu beasiswa', 'berlaku_sampai' => today()->subDay()]);
    expect(app(KrsLunas::class)->failure($w['a'], $s))->not->toBeNull();
    $d->update(['berlaku_sampai' => today()->addWeek()]);
    expect(app(KrsLunas::class)->failure($w['a'], $s))->toBeNull();
    $d->delete();

    // Paid off → allowed.
    app(Kasir::class)->catatTunai($t, keuanganUser(), 2000000, null, null);
    $service->submit($krs->fresh());
    expect($krs->fresh()->status)->not->toBe('draf');
});

it('guards the finance pages and actions across roles and programs', function () {
    Storage::fake('local');
    $w = keuanganDunia();
    $ta = tagihanUntuk($w['a']);
    $tc = tagihanUntuk($w['c']);
    $k1 = keuanganUser($w['p1']->id);
    $baak = siakadUser('baak');
    $route = fn (string $n, array $p = []) => route('dk.siakad.admin.'.$n, $p);

    // Student: own bill page & list only; no staff pages.
    $this->actingAs($w['aUser'])->get($route('tagihan.saya'))->assertOk()->assertSee($ta->nomor)->assertDontSee($tc->nomor)->assertSee(helpMark('keuangan.help.my_bills'), false);
    $this->actingAs($w['aUser'])->get($route('keuangan.tagihan.show', ['tagihan' => $ta->id]))->assertOk();
    $this->actingAs($w['bUser'])->get($route('keuangan.tagihan.show', ['tagihan' => $ta->id]))->assertForbidden();
    foreach (['keuangan.tagihan', 'keuangan.massal', 'keuangan.pembayaran', 'tarif', 'dispensasi'] as $page) {
        $this->actingAs($w['aUser'])->get($route($page))->assertForbidden();
    }
    Livewire::actingAs($w['bUser'])->test(TagihanDetail::class, ['tagihanId' => $ta->id])->assertForbidden();
    Livewire::actingAs($w['aUser'])->test(TagihanDetail::class, ['tagihanId' => $ta->id])
        ->assertSee(__('siakad::siakad.keuangan.upload_title'))->assertDontSee(__('siakad::siakad.keuangan.record_cash'))
        ->set('jumlah', '1000')->set('bukti', UploadedFile::fake()->image('b.jpg'))->call('sendProof')->assertSet('error', null);
    $pending = Pembayaran::withoutDataScope()->where('tagihan_id', $ta->id)->sole();
    Livewire::actingAs($w['aUser'])->test(TagihanDetail::class, ['tagihanId' => $ta->id])->call('accept', $pending->id)->assertForbidden();

    // Finance staff of program 1: own program; other program forbidden.
    foreach (['keuangan.tagihan', 'keuangan.massal', 'keuangan.pembayaran', 'tarif', 'dispensasi'] as $page) {
        $this->actingAs($k1)->get($route($page))->assertOk();
    }
    $this->actingAs($k1)->get($route('keuangan.tagihan.show', ['tagihan' => $tc->id]))->assertForbidden();
    Livewire::actingAs($k1)->test(TagihanDetail::class, ['tagihanId' => $tc->id])->assertForbidden();
    Livewire::actingAs($k1)->test(TagihanDetail::class, ['tagihanId' => $ta->id])->call('accept', $pending->id)->assertSet('error', null);
    expect($pending->fresh()->status)->toBe(Pembayaran::DITERIMA);
    Livewire::actingAs($k1)->test(DispensasiForm::class)->set('data.mahasiswa_id', (string) $w['c']->id)->set('data.semester_id', (string) semester()->id)
        ->set('data.alasan', 'x')->set('data.berlaku_sampai', today()->toDateString())->call('submit')->assertHasErrors('data.mahasiswa_id');
    Livewire::actingAs($k1)->test(TagihanManual::class)->set('data.mahasiswa_id', (string) $w['c']->id)->set('data.jenis', 'lain')
        ->set('data.items', 'Denda=1000')->call('submit')->assertHasErrors('data.mahasiswa_id');
    Livewire::actingAs($k1)->test(MahasiswaKeuanganForm::class)->call('open', ['id' => $w['c']->id])->assertForbidden();
    Livewire::actingAs($k1)->test(MahasiswaKeuanganForm::class)->call('open', ['id' => $w['a']->id])
        ->set('data.kelompok_ukt', 'IV')->set('data.potongan_jenis', 'persen')->set('data.potongan_nilai', '25')->call('submit')->assertHasNoErrors();
    expect($w['a']->fresh()->kelompok_ukt)->toBe('IV')->and((float) $w['a']->fresh()->potongan_nilai)->toBe(25.0);

    // BAAK: may look at bills, not manage money.
    $this->actingAs($baak)->get($route('keuangan.tagihan'))->assertOk();
    $this->actingAs($baak)->get($route('keuangan.tagihan.show', ['tagihan' => $tc->id]))->assertOk();
    foreach (['keuangan.massal', 'keuangan.pembayaran'] as $page) {
        $this->actingAs($baak)->get($route($page))->assertForbidden();
    }
    Livewire::actingAs($baak)->test(TagihanMassal::class)->assertForbidden();
    Livewire::actingAs($baak)->test(TagihanDetail::class, ['tagihanId' => $tc->id])->assertDontSee(__('siakad::siakad.keuangan.record_cash'))
        ->set('jumlah', '1000')->call('recordCash')->assertForbidden();
    Livewire::actingAs($baak)->test(MahasiswaKeuanganForm::class)->call('open', ['id' => $w['a']->id])->assertForbidden();
});

it('creates bills from the UI: bulk preview then create, manual items', function () {
    $w = keuanganDunia();
    $s = semester();
    Tarif::withoutDataScope()->create(['prodi_id' => $w['p1']->id, 'jenis' => 'ukt', 'nama' => 'UKT', 'nominal' => 4000000]);
    $k1 = keuanganUser($w['p1']->id);

    Livewire::actingAs($k1)->test(TagihanMassal::class)->set('semesterId', (string) $s->id)->call('showPreview')
        ->assertSee(__('siakad::siakad.keuangan.bulk_create', ['count' => 2]))->call('create');
    expect(Tagihan::withoutDataScope()->where('semester_id', $s->id)->count())->toBe(2);

    Livewire::actingAs($k1)->test(TagihanManual::class)->set('data.mahasiswa_id', (string) $w['a']->id)->set('data.jenis', 'praktikum')
        ->set('data.items', "Lab jaringan=250.000\nModul=50000")->call('submit')->assertHasNoErrors();
    expect((float) Tagihan::withoutDataScope()->where('jenis', 'praktikum')->sole()->total)->toBe(300000.0);
});

it('lets students pay a bill online through Midtrans and records an accepted payment once', function () {
    $prodi = prodi('55201');
    $m = mahasiswa('2025000901', $prodi->id);
    $user = akunUntuk($m);
    $m->refresh();
    $t = tagihanUntuk($m, 3000000);
    settings()->set('payment.midtrans.enabled', true);
    settings()->set('payment.midtrans.mode', 'sandbox');
    settings()->set('payment.midtrans.server_key', 'SB-Mid-server-test');
    $status = [];
    Http::fake(function (Request $r) use (&$status) {
        if (str_contains($r->url(), '/snap/v1/transactions')) {
            return Http::response(['token' => 'tok', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/tok'], 201);
        }

        return Http::response($status);
    });

    Livewire::actingAs($user)->test(TagihanDetail::class, ['tagihanId' => $t->id])
        ->assertSeeHtml('data-siakad-pay-online')->assertSee('Rp 3.000.000');
    // Someone else's bill is refused.
    $lain = akunUntuk(mahasiswa('2025000902', $prodi->id));
    $this->actingAs($lain)->post(route('dk.payment.start'), ['type' => 'siakad.tagihan', 'id' => (string) $t->id])->assertForbidden();

    $this->actingAs($user)->post(route('dk.payment.start'), ['type' => 'siakad.tagihan', 'id' => (string) $t->id])
        ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/tok');
    $trx = Transaction::query()->sole();
    expect($trx->amount)->toBe(3000000);

    $status = ['status_code' => '200', 'order_id' => $trx->order_id, 'gross_amount' => '3000000.00', 'currency' => 'IDR',
        'transaction_status' => 'settlement', 'fraud_status' => 'accept', 'payment_type' => 'qris', 'transaction_id' => 'mt-1'];
    $payload = $status + ['signature_key' => hash('sha512', $trx->order_id.'200'.'3000000.00'.'SB-Mid-server-test')];
    $this->postJson(route('dk.payment.midtrans.notification'), $payload)->assertOk();
    $this->postJson(route('dk.payment.midtrans.notification'), $payload)->assertOk(); // repeated notification

    $t->refresh();
    $p = Pembayaran::withoutDataScope()->where('tagihan_id', $t->id)->sole();
    expect($t->status)->toBe(Tagihan::LUNAS)->and($p->metode)->toBe(Pembayaran::ONLINE)->and($p->status)->toBe(Pembayaran::DITERIMA)
        ->and((float) $p->jumlah)->toBe(3000000.0)->and($p->nomor)->not->toBeNull()->and($p->catatan)->toContain($trx->order_id);

    // Paid bills cannot be paid again; disabled gateway hides the button.
    $this->actingAs($user)->post(route('dk.payment.start'), ['type' => 'siakad.tagihan', 'id' => (string) $t->id])->assertForbidden();
    settings()->set('payment.midtrans.enabled', false);
    $t2 = tagihanUntuk($m, 100000);
    Livewire::actingAs($user)->test(TagihanDetail::class, ['tagihanId' => $t2->id])->assertDontSeeHtml('data-siakad-pay-online');
});

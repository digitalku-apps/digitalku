<?php

use App\Models\User;
use App\Siakad\Keuangan\Akses;
use App\Siakad\Keuangan\Models\Dispensasi;
use App\Siakad\Keuangan\Models\Pembayaran;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Keuangan\Models\Tarif;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;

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

<?php

use App\Siakad\Keuangan\Livewire\PenerimaanTable;
use App\Siakad\Keuangan\Livewire\RingkasanPenerimaan;
use App\Siakad\Keuangan\Models\Pembayaran;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Keuangan\Penerimaan;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()->setLocale('id');
    $this->travelTo(now()->setDate(2026, 3, 20));
});

function bayar(Mahasiswa $m, string $jenis, float $jumlah, string $tanggal, string $status = Pembayaran::DITERIMA, string $metode = Pembayaran::TRANSFER): Pembayaran
{
    $t = Tagihan::withoutDataScope()->create(['mahasiswa_id' => $m->id, 'prodi_id' => $m->prodi_id, 'jenis' => $jenis, 'subtotal' => $jumlah, 'total' => $jumlah]);

    return Pembayaran::withoutDataScope()->create(['tagihan_id' => $t->id, 'prodi_id' => $m->prodi_id, 'jumlah' => $jumlah, 'metode' => $metode, 'tanggal' => $tanggal, 'status' => $status]);
}

it('sums accepted payments of the period by program, bill type and method, within scope', function () {
    $p1 = prodi('55201');
    $p2 = prodi('57201');
    $a = mahasiswa('2501', $p1->id);
    $b = mahasiswa('2601', $p2->id);
    bayar($a, 'ukt', 3000000, '2026-03-05');
    bayar($a, 'praktikum', 500000, '2026-03-10', metode: Pembayaran::TUNAI);
    bayar($a, 'ukt', 1000000, '2026-03-11', Pembayaran::DITOLAK);
    bayar($a, 'ukt', 2000000, '2026-02-28'); // previous month
    bayar($b, 'ukt', 4000000, '2026-03-06');

    $staff = siakadUser('keuangan');
    app(DataScopes::class)->set($staff, 'keuangan', ['prodi' => [$p1->id]]);
    $this->actingAs($staff);

    $r = app(Penerimaan::class)->ringkasan([]);
    expect([$r['total'], $r['count']])->toBe([3500000.0, 2])
        ->and($r['jenis'])->toBe([['label' => __('siakad::siakad.keuangan.jenis_ukt'), 'count' => 1, 'total' => 3000000.0], ['label' => __('siakad::siakad.keuangan.jenis_praktikum'), 'count' => 1, 'total' => 500000.0]])
        ->and(array_column($r['prodi'], 'total'))->toBe([3500000.0])
        ->and(app(Penerimaan::class)->ringkasan(['dari' => '2026-02-01', 'metode' => 'transfer'])['total'])->toBe(5000000.0);

    $this->get(route('dk.siakad.admin.keuangan.laporan'))->assertOk()->assertSee('Rp 3.500.000');
    Livewire::test(PenerimaanTable::class)->assertSee('2501')->assertDontSee('2601')
        ->set('filters.jenis', 'praktikum')->assertDispatched('siakad-penerimaan-filters')->assertSee('Rp 500.000')->assertDontSee('Rp 3.000.000');
    Livewire::test(RingkasanPenerimaan::class)->call('apply', ['jenis' => 'praktikum'])->assertSee('Rp 500.000')->assertDontSee('Rp 3.500.000');

    $this->actingAs(akunUntuk($a))->get(route('dk.siakad.admin.keuangan.laporan'))->assertForbidden();
});

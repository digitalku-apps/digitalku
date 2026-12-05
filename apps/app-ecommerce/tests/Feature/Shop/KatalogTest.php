<?php

use App\Shop\Katalog\Katalog;
use App\Shop\Katalog\Livewire\AtributForm;
use App\Shop\Katalog\Livewire\KategoriTable;
use App\Shop\Katalog\Livewire\ProdukDetail;
use App\Shop\Katalog\Livewire\ProdukForm;
use App\Shop\Katalog\Livewire\VarianForm;
use App\Shop\Katalog\Models\Category;
use App\Shop\Katalog\Models\Product;
use App\Shop\Katalog\Models\Variant;
use App\Shop\Stok\Livewire\StokForm;
use App\Shop\Stok\Models\StockMovement;
use App\Shop\Stok\Stok;
use App\Shop\Stok\StokException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('creates a simple product with its variant and opening stock from the drawer', function () {
    $manager = shopUser('manajer-toko');
    $kategori = Category::query()->create(['nama' => ['id' => 'Pakaian'], 'slug' => 'pakaian']);

    Livewire::actingAs($manager)->test(ProdukForm::class)
        ->set('data.tipe', 'sederhana')->set('data.nama.id', 'Kaos Polos')->set('data.categories', [(string) $kategori->id])
        ->set('data.sku', 'kaos-01')->set('data.harga', 75000)->set('data.berat', 200)->set('data.stok_awal', 12)
        ->call('submit')->assertHasNoErrors()->assertRedirect();

    $p = Product::query()->sole();
    $v = $p->variants()->sole();
    expect($p->slug)->toBe('kaos-polos')->and($p->categories->pluck('id')->all())->toBe([$kategori->id])
        ->and($v->sku)->toBe('KAOS-01')->and($v->harga)->toBe(75000)->and($v->berat)->toBe(200)->and($v->stok)->toBe(12)
        ->and($v->movements()->sole()->jenis)->toBe(StockMovement::AWAL);

    // Same name again → next free slug; the SKU must be unique.
    Livewire::actingAs($manager)->test(ProdukForm::class)
        ->set('data.tipe', 'sederhana')->set('data.nama.id', 'Kaos Polos')->set('data.sku', 'KAOS-01')->set('data.harga', 1)
        ->call('submit')->assertHasErrors('data.sku');
    expect(produk('Kaos Polos')->slug)->toBe('kaos-polos-2');

    $this->actingAs($manager)->get(route('dk.shop.admin.produk.show', $p))->assertOk()->assertSee('KAOS-01')
        ->assertSee(helpMark('produk.help.summary'), false)->assertSee(helpMark('varian.help.list'), false);
});

it('generates one variant per combination and keeps variants that have stock history', function () {
    $manager = shopUser('manajer-toko');
    $warna = atribut('Warna', ['Merah', 'Biru']);
    $ukuran = atribut('Ukuran', ['M', 'L']);
    $p = app(Katalog::class)->buat(['tipe' => 'bervariasi', 'nama' => ['id' => 'Kemeja'], 'status' => 'draf']);
    expect($p->variants()->count())->toBe(0);
    $this->actingAs($manager)->get(route('dk.shop.admin.produk.show', $p))->assertOk()->assertSee('data-shop-value="'.$warna->values()->first()->id.'"', false)
        ->assertSee(helpMark('varian.help.setup'), false);

    $ids = fn ($a, $names) => $a->values()->whereIn('nilai', $names)->pluck('id')->map(fn ($id) => (string) $id)->all();
    Livewire::actingAs($manager)->test(ProdukDetail::class, ['productId' => $p->id])
        ->set('pilihan', [$warna->id => $ids($warna, ['Merah', 'Biru']), $ukuran->id => $ids($ukuran, ['M', 'L'])])
        ->call('aturVarian')->assertHasNoErrors();
    $variants = $p->variants()->with('values')->get();
    expect($variants)->toHaveCount(4)->and($variants->map->label()->sort()->values()->all())->toBe(['Biru / L', 'Biru / M', 'Merah / L', 'Merah / M'])
        ->and($variants->pluck('sku')->all())->toContain('KEMEJA-MERAH-M');

    // Price set on the first variant is copied to new combinations.
    $first = $variants->first();
    Livewire::actingAs($manager)->test(VarianForm::class)->call('open', ['id' => $first->id])
        ->set('data.harga', 120000)->set('data.harga_coret', 100000)->call('submit')->assertHasErrors('data.harga_coret')
        ->set('data.harga_coret', 150000)->call('submit')->assertHasNoErrors();
    $merahL = $variants->first(fn (Variant $v) => $v->label() === 'Merah / L');
    app(Stok::class)->ubah($merahL, 3, StockMovement::MASUK);

    // Drop "L": Merah/L has history → switched off; Biru/L is deleted.
    $hasil = app(Katalog::class)->aturVarian($p, [$warna->id => $ids($warna, ['Merah', 'Biru']), $ukuran->id => $ids($ukuran, ['M'])]);
    expect($hasil)->toBe(['dibuat' => 0, 'dihapus' => 1, 'dinonaktifkan' => 1])
        ->and($merahL->fresh()->aktif)->toBeFalse()->and($p->variants()->count())->toBe(3);

    // Add "Hijau": new variant takes the template price.
    $warna->values()->create(['nilai' => 'Hijau', 'urutan' => 3]);
    app(Katalog::class)->aturVarian($p, [$warna->id => $ids($warna, ['Merah', 'Biru', 'Hijau']), $ukuran->id => $ids($ukuran, ['M'])]);
    expect(Variant::query()->where('sku', 'KEMEJA-HIJAU-M')->value('harga'))->toBe(120000);

    // Attribute values in use cannot be removed.
    Livewire::actingAs($manager)->test(AtributForm::class)->call('open', ['id' => $ukuran->id])
        ->set('data.nilai', 'L')->call('submit')->assertHasErrors('data.nilai');
    expect($ukuran->values()->count())->toBe(2);
});

it('changes stock only through movements and refuses to go below zero', function () {
    $p = produk('Topi', stok: 5);
    $v = $p->variants()->sole();
    $stok = app(Stok::class);

    $stok->ubah($v, -2, StockMovement::KELUAR, 'rusak');
    expect($v->fresh()->stok)->toBe(3);
    expect(fn () => $stok->ubah($v, -4, StockMovement::KELUAR))->toThrow(StokException::class);
    expect($v->fresh()->stok)->toBe(3);

    expect($stok->setFisik($v, 3))->toBeNull();
    $stok->setFisik($v, 1, 'opname');
    expect($v->fresh()->stok)->toBe(1)
        ->and(StockMovement::query()->where('variant_id', $v->id)->orderBy('id')->pluck('jumlah')->all())->toBe([5, -2, -2])
        ->and(StockMovement::query()->latest('id')->first()->stok_setelah)->toBe(1);

    // Backorders allowed → may go negative; untracked stock never blocks a sale.
    $v->forceFill(['izinkan_habis' => true])->save();
    $stok->ubah($v, -3, StockMovement::PENJUALAN);
    expect($v->fresh()->stok)->toBe(-2)->and($v->fresh()->available(10))->toBeTrue();
});

it('lets warehouse staff change stock but not products, and cashiers only look', function () {
    $p = produk('Sabun', stok: 10);
    $v = $p->variants()->sole();
    $gudang = shopUser('staf-gudang');
    $kasir = shopUser('kasir');

    Livewire::actingAs($gudang)->test(StokForm::class)->call('open', ['id' => $v->id])
        ->set('data.jenis', 'keluar')->set('data.jumlah', 11)->call('submit')->assertHasErrors('data.jumlah')
        ->set('data.jumlah', 4)->call('submit')->assertHasNoErrors();
    expect($v->fresh()->stok)->toBe(6);
    Livewire::actingAs($gudang)->test(StokForm::class)->call('open', ['id' => $v->id])
        ->set('data.jenis', 'penyesuaian')->set('data.fisik', 9)->call('submit')->assertHasNoErrors();
    expect($v->fresh()->stok)->toBe(9);

    $this->actingAs($gudang)->get(route('dk.shop.admin.stok'))->assertOk()->assertSee(helpMark('stok.help.table'), false);
    $this->actingAs($gudang)->get(route('dk.shop.admin.stok.riwayat'))->assertOk();
    Livewire::actingAs($gudang)->test(ProdukForm::class)->call('open', ['id' => $p->id])->assertForbidden();

    $this->actingAs($kasir)->get(route('dk.shop.admin.produk'))->assertOk()->assertDontSee('data-shop-create', false);
    $this->actingAs($kasir)->get(route('dk.shop.admin.produk.show', $p))->assertOk()->assertDontSee('data-shop-edit-variant', false);
    Livewire::actingAs($kasir)->test(StokForm::class)->call('open', ['id' => $v->id])->assertForbidden();
    Livewire::actingAs($kasir)->test(ProdukDetail::class, ['productId' => $p->id])->call('simpanGaleri')->assertForbidden();
    $this->actingAs($kasir)->get(route('dk.shop.admin.kategori'))->assertForbidden();
    auth()->logout();
    $this->get(route('dk.shop.admin.produk'))->assertRedirect();
});

it('blocks deleting categories that are still used and shows catalog pages with help', function () {
    $manager = shopUser('manajer-toko');
    $induk = Category::query()->create(['nama' => ['id' => 'Pakaian'], 'slug' => 'pakaian']);
    $anak = Category::query()->create(['nama' => ['id' => 'Kaos'], 'slug' => 'kaos', 'parent_id' => $induk->id]);
    $p = produk('Kaos Hitam');
    $p->categories()->attach($anak->id);
    expect($anak->path())->toBe('Pakaian › Kaos')->and(Category::options($induk->id))->toBe([]);

    Livewire::actingAs($manager)->test(KategoriTable::class)->call('runAction', 'delete', $induk->id);
    Livewire::actingAs($manager)->test(KategoriTable::class)->call('runAction', 'delete', $anak->id);
    expect(Category::query()->count())->toBe(2);

    foreach (['produk', 'kategori', 'merek', 'atribut'] as $page) {
        $this->actingAs($manager)->get(route('dk.shop.admin.'.$page))->assertOk()->assertSee(helpMark($page.'.help.table'), false);
    }
});

<?php

use App\Shop\Install\AsalKirimStep;
use App\Shop\Install\DemoSeeder;
use App\Shop\Install\TokoStep;
use App\Shop\Katalog\Models\Product;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Promo\Models\Coupon;
use Digitalku\Core\Theme\ThemeManager;
use Digitalku\Modules\Installer\Demo\Demo;
use Digitalku\Modules\Installer\InstallerRegistry;
use Digitalku\Modules\Installer\Steps\Context;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('adds the store and shipping-origin steps after the identity step, and the demo seeder', function () {
    $registry = app(InstallerRegistry::class);
    $keys = array_values(array_map(fn ($s) => $s->key(), $registry->steps()));

    expect(array_search('shop_toko', $keys, true))->toBe(array_search('identity', $keys, true) + 1)
        ->and(array_search('shop_asal_kirim', $keys, true))->toBe(array_search('shop_toko', $keys, true) + 1)
        ->and($registry->seeders())->toContain(DemoSeeder::class);
});

it('saves store details, activates the chosen theme and stores the shipping origin', function () {
    $context = new Context;
    (new TokoStep)->handle(['telepon' => '022-123', 'email' => 'toko@x.test', 'whatsapp' => '0812 1111 2222', 'rekening' => "BCA 123 a.n. Toko\nBRI 456", 'theme' => 'modern'], $context);
    (new AsalKirimStep)->handle(['alamat' => 'Jl. Asia Afrika 1', 'provinsi' => 'Jawa Barat', 'kota' => 'Bandung', 'kecamatan' => null, 'kode_pos' => '40111', 'telepon' => null], $context);

    expect(setting('general.identity.phone'))->toBe('022-123')
        ->and(setting('toko.kontak.whatsapp'))->toBe('0812 1111 2222')
        ->and(setting('toko.pembayaran.rekening'))->toContain('BRI 456')
        ->and(app(ThemeManager::class)->current()?->name)->toBe('modern')
        ->and(setting('shipping.origin.kota'))->toBe('Bandung');
    expect((new TokoStep)->rules($context)['theme'])->toContain('in:classic,modern,minimal,atelier,voltage,pasar,bloom,nest');
});

it('creates a silent demo store and removes it completely, pictures included', function () {
    Storage::fake('public');
    Notification::fake();
    settings()->set('toko.pembayaran.rekening', 'BCA 123');
    $mine = produk('Produk Saya', 10000, 5);

    app(Demo::class)->recording(fn () => (new DemoSeeder)->setContainer(app())->__invoke());

    $demo = Product::query()->where('slug', '!=', $mine->slug)->get();
    expect($demo)->toHaveCount(20)
        ->and($demo->where('unggulan', true)->count())->toBeGreaterThanOrEqual(6)
        ->and(Product::query()->where('tipe', Product::BERVARIASI)->count())->toBe(6)
        ->and(Coupon::query()->where('kode', DemoSeeder::KUPON)->exists())->toBeTrue()
        ->and(Customer::query()->count())->toBe(3)
        ->and(Order::query()->count())->toBe(8)
        ->and(Order::query()->where('status', Order::SELESAI)->count())->toBe(3)
        ->and(Order::query()->whereNotNull('kupon_kode')->count())->toBe(1);
    Storage::disk('public')->assertExists($demo->first()->gambar);
    Notification::assertNothingSent();
    $this->get('/')->assertOk()->assertSee('Kaos Polos Premium');

    app(Demo::class)->remove();

    expect(Product::withTrashed()->pluck('slug')->all())->toBe([$mine->slug])
        ->and(Order::query()->count())->toBe(0)
        ->and(Customer::withTrashed()->count())->toBe(0)
        ->and(Coupon::query()->count())->toBe(0);
    expect(Storage::disk('public')->allFiles('toko/produk'))->toBe([]);
});

<?php

use App\Models\User;
use App\Shop\Katalog\Katalog;
use App\Shop\Katalog\Models\Attribute;
use App\Shop\Katalog\Models\Brand;
use App\Shop\Katalog\Models\Category;
use App\Shop\Katalog\Models\Product;
use App\Shop\Pelanggan\Models\Customer;
use Digitalku\Core\Access\PermissionRegistry;
use Illuminate\Support\Str;

/** Shared helpers for the Shop feature tests. */
function shopUser(string $role, array $attributes = []): User
{
    static $n = 0;
    $n++;
    app(PermissionRegistry::class)->sync();
    $user = User::create($attributes + ['name' => ucfirst($role).' '.$n, 'username' => str_replace('-', '', $role).$n, 'email' => "{$role}{$n}@x.test", 'password' => 'Secret123']);
    $user->assignRole($role);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    return $user;
}

function helpMark(string $key): string
{
    return 'data-help="'.e(__('shop::shop.'.$key)).'"';
}

/** Attribute with values, e.g. atribut('Ukuran', ['S', 'M']). */
function atribut(string $nama, array $nilai): Attribute
{
    $a = Attribute::query()->create(['nama' => ['id' => $nama], 'kode' => Str::slug($nama)]);
    foreach ($nilai as $i => $v) {
        $a->values()->create(['nilai' => $v, 'urutan' => $i]);
    }

    return $a;
}

/** Simple product with one variant and opening stock. */
function produk(string $nama, int $harga = 10000, int $stok = 0, string $tipe = 'sederhana'): Product
{
    return app(Katalog::class)->buat(['tipe' => $tipe, 'nama' => ['id' => $nama], 'status' => 'terbit', 'harga' => $harga, 'stok_awal' => $stok]);
}

/** Verified, active store customer (guard "customer"). */
function pelanggan(array $attributes = []): Customer
{
    static $n = 0;
    $n++;
    $c = Customer::query()->create($attributes + ['nama' => 'Pembeli '.$n, 'email' => "pembeli{$n}@x.test", 'password' => 'Rahasia123']);
    if (! array_key_exists('email_verified_at', $attributes)) {
        $c->markEmailAsVerified();
    }

    return $c;
}

/** @return array<string, string> valid address input */
function alamatInput(array $override = []): array
{
    return $override + ['penerima' => 'Budi', 'telepon' => '081234567890', 'alamat' => 'Jl. Merdeka 1', 'provinsi' => 'Jawa Barat', 'kota' => 'Bandung', 'kode_pos' => '40111'];
}

/** @return array{pakaian: Category, kaosKat: Category, kaos: Product, topi: Product, mug: Product} */
function katalogDemo(): array
{
    $pakaian = Category::query()->create(['nama' => ['id' => 'Pakaian'], 'slug' => 'pakaian']);
    $kaosKat = Category::query()->create(['nama' => ['id' => 'Kaos'], 'slug' => 'kaos', 'parent_id' => $pakaian->id]);
    $merek = Brand::query()->create(['nama' => 'Lokal', 'slug' => 'lokal']);
    $kaos = produk('Kaos Polos', 50000, 5);
    $kaos->update(['brand_id' => $merek->id, 'unggulan' => true]);
    $kaos->categories()->sync([$kaosKat->id]);
    $kaos->variants()->first()->update(['harga_coret' => 80000]);
    $topi = produk('Topi Rimba', 30000, 0);
    $mug = produk('Mug Kopi', 90000, 3);
    $mug->categories()->sync([$pakaian->id]);

    return compact('pakaian', 'kaosKat', 'kaos', 'topi', 'mug');
}

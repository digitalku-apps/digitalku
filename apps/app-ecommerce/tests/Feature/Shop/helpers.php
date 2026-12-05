<?php

use App\Models\User;
use App\Shop\Katalog\Katalog;
use App\Shop\Katalog\Models\Attribute;
use App\Shop\Katalog\Models\Product;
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

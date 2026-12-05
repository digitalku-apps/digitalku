<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves the store home page', function () {
    $this->get('/')->assertOk()->assertSee(__('shop::shop.situs.welcome'));
});

it('registers the store roles and lets only the store manager change store settings', function () {
    $manager = shopUser('manajer-toko');
    expect($manager->can('shop.settings.update'))->toBeTrue();

    $this->actingAs($manager)->get(route('dk.admin.settings', ['category' => 'toko']))->assertOk()
        ->assertSee(__('shop::shop.settings.pesanan.label'));

    foreach (['kasir', 'staf-gudang', 'cs'] as $role) {
        expect(shopUser($role)->can('shop.settings.update'))->toBeFalse();
    }
});

it('provides store settings defaults', function () {
    expect(setting('toko.pesanan.batas_bayar_jam'))->toBe(24)
        ->and(setting('toko.pesanan.checkout_tamu'))->toBeTrue()
        ->and(setting('toko.pesanan.format_nomor'))->toBe('INV/{Ymd}/{urut}');
});

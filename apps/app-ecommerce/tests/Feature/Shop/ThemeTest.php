<?php

use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('ships valid store themes', function () {
    $themes = app(ThemeManager::class);
    foreach (['classic', 'modern', 'minimal', 'atelier', 'voltage', 'pasar', 'bloom', 'nest'] as $name) {
        $theme = $themes->find($name);
        expect($theme)->not->toBeNull()
            ->and($theme->app)->toBe('app-ecommerce')
            ->and($themes->errors($theme))->toBe([]);
    }
});

it('renders the storefront in every theme with the attribution footer', function (string $name) {
    app(ThemeManager::class)->activate($name);
    $data = katalogDemo();

    $this->get('/')->assertOk()->assertSee('tk '.$name, false)->assertSee('data-home-unggulan', false)
        ->assertSee('Kaos Polos')->assertSee('Pakaian')->assertSee('-38%')->assertSee('Powered by');
    $this->get('/kategori/pakaian')->assertOk()->assertSee('data-filter-produk', false)->assertSee('Mug Kopi')->assertDontSee('Topi Rimba');
    $this->get('/produk?q=topi')->assertOk()->assertSee('Topi Rimba')->assertDontSee('Mug Kopi');

    $varian = $data['kaos']->variants()->first();
    $this->get('/produk/'.$data['kaos']->slug)->assertOk()->assertSee('data-tambah-keranjang', false)->assertSee('Lokal');
    $this->post('/keranjang', ['variant_id' => $varian->id, 'qty' => 2])->assertRedirect();

    $this->app->forgetScopedInstances(); // store data is cached per request; tests reuse one app
    $this->get('/keranjang')->assertOk()->assertSee('data-baris="'.$varian->id.'"', false)->assertSee('tk-cart-count', false)->assertSee('data-checkout', false);
    // Pages without a theme view fall back to the app's view inside the theme layout.
    $this->get('/checkout')->assertOk()->assertSee('data-checkout-form', false)->assertSee('tk-footer', false);
})->with(['classic', 'modern', 'minimal', 'atelier', 'voltage', 'pasar', 'bloom', 'nest']);

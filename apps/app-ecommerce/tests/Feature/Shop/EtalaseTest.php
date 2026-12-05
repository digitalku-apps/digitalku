<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows categories, featured and new products on the home page with the shared store data', function () {
    katalogDemo();
    $this->get('/')->assertOk()->assertSee('data-home-kategori', false)->assertSee('Pakaian</a> (2)', false)
        ->assertSee('data-home-unggulan', false)->assertSee('Kaos Polos')->assertSee('Mug Kopi');
});

it('filters the catalog by category (with sub-categories), brand, price and stock, and sorts it', function () {
    katalogDemo();
    $this->get('/kategori/pakaian')->assertOk()->assertSee('Kaos Polos')->assertSee('Mug Kopi')->assertDontSee('Topi Rimba')->assertSee('Kaos');
    $this->get('/kategori/kaos')->assertOk()->assertSee('Kaos Polos')->assertDontSee('Mug Kopi');
    $this->get('/kategori/tidak-ada')->assertNotFound();
    $this->get('/produk?merek=lokal')->assertSee('Kaos Polos')->assertDontSee('Mug Kopi');
    $this->get('/produk?min=40000&max=60000')->assertSee('Kaos Polos')->assertDontSee('Topi Rimba')->assertDontSee('Mug Kopi');
    $this->get('/produk?tersedia=1')->assertDontSee('Topi Rimba')->assertSee('Mug Kopi');
    $this->get('/produk?urut=termurah')->assertSeeInOrder(['Topi Rimba', 'Kaos Polos', 'Mug Kopi']);
    $this->get('/produk?urut=termahal')->assertSeeInOrder(['Mug Kopi', 'Kaos Polos', 'Topi Rimba']);
    $this->get('/produk?q=topi')->assertSee('Topi Rimba')->assertDontSee('Mug Kopi');
});

it('gives product pages related products, the strike price and Product structured data', function () {
    katalogDemo();
    $this->get('/produk/kaos-polos')->assertOk()->assertSee('Rp 80.000')
        ->assertSee('<script type="application/ld+json">', false)->assertSee('"@type":"Product"', false)->assertSee('"lowPrice":50000', false)
        ->assertSee('og:type', false);
    $this->get('/produk/mug-kopi')->assertOk();
    $this->get('/sitemap-id-1.xml')->assertOk()->assertSee('/produk/kaos-polos', false)->assertSee('/kategori/pakaian', false);
});

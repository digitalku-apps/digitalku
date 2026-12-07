<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves the news home page', function () {
    $this->get('/')->assertOk()->assertSee(__('news::news.situs.welcome'));
});

it('registers the newsroom roles and lets only the editor in chief change news settings', function () {
    $chief = newsUser('pemimpin-redaksi');
    expect($chief->can('news.settings.update'))->toBeTrue();

    $this->actingAs($chief)->get(route('dk.admin.settings', ['category' => 'berita']))->assertOk()
        ->assertSee(__('news::news.settings.redaksi.label'));

    foreach (['editor', 'penulis', 'kontributor', 'iklan'] as $role) {
        expect(newsUser($role)->can('news.settings.update'))->toBeFalse();
    }
});

it('provides news settings defaults', function () {
    expect(setting('berita.redaksi.format_url'))->toBe('rubrik')
        ->and(setting('berita.redaksi.terbit_sendiri'))->toBeFalse()
        ->and(setting('berita.redaksi.per_halaman'))->toBe(12);
});

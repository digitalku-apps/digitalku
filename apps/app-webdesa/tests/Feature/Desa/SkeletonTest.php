<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('serves the village home page', function () {
    $this->get('/')->assertOk()->assertSee('data-desa-menu', false)->assertSee('Powered by');
});

it('registers the village roles and lets only the secretary change village settings', function () {
    $sekretaris = desaUser('sekretaris');
    expect($sekretaris->can('desa.settings.update'))->toBeTrue();

    $this->actingAs($sekretaris)->get(route('dk.admin.settings', ['category' => 'desa']))->assertOk()
        ->assertSee(__('desa::desa.settings.profil.label'))->assertSee(__('desa::desa.settings.kabar.label'))->assertSee(__('desa::desa.settings.statistik.label'))->assertSee(__('desa::desa.settings.pengaduan.label'))->assertSee(__('desa::desa.statistik.kategori_pekerjaan'));

    foreach (['kepala-desa', 'operator', 'pelayanan', 'penulis'] as $role) {
        expect(desaUser($role)->can('desa.settings.update'))->toBeFalse();
    }
    $this->actingAs(desaUser('operator'))->get(route('dk.admin.settings', ['category' => 'desa']))->assertForbidden();
});

it('provides village settings defaults', function () {
    expect(setting('desa.profil.jenis'))->toBe('desa')
        ->and(setting('desa.kabar.terbit_sendiri'))->toBeFalse()
        ->and(setting('desa.kabar.per_halaman'))->toBe(9);
});

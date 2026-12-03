<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['app.debug' => false, 'dk.support.email' => 'help@kampus.test']);
    Route::get('/boom', fn () => throw new RuntimeException('boom'));
});

it('names the support contact on server error pages but not on not-found pages', function () {
    $this->get('/boom')->assertStatus(500)
        ->assertSee(__('dk::ui.error.support', ['email' => 'help@kampus.test']), false)
        ->assertSee('mailto:help@kampus.test', false);

    $this->get('/missing-page')->assertNotFound()->assertDontSee('data-dk-support', false);
});

it('gives the admin pages the warning shown when a request fails', function () {
    $this->actingAs(makeUser())->get(route('dk.admin.dashboard'))
        ->assertSee('<meta name="dk-error" content="'.e(__('dk::ui.error.support', ['email' => 'help@kampus.test'])).'" data-debug="0">', false);
});

it('always shows the support contact in the admin footer and on the sign-in page', function () {
    $this->get(route('dk.login'))->assertOk()->assertSee('mailto:help@kampus.test', false);
    $this->actingAs(makeUser())->get(route('dk.admin.dashboard'))->assertOk()
        ->assertSee('data-dk-support', false)->assertSee(__('dk::ui.error.contact', ['email' => 'help@kampus.test']));
});

it('tints info cards by variant instead of plain white', function () {
    expect(Blade::render('<x-dk::stat-card label="A" value="1" variant="warning" />'))->toContain('bg-warning-600')
        ->and(Blade::render('<x-dk::stat-card label="A" value="1" variant="unknown" />'))->toContain('bg-primary-600');
});

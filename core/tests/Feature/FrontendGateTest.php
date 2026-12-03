<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    settings()->set('language.default.locale', 'id');
    settings()->set('language.default.active', ['id', 'en']);
    Route::middleware('web')->group(fn () => Route::dkLocalized(function () {
        Route::get('/', fn () => 'beranda')->name('front.home');
        Route::get('berita', fn () => 'berita')->name('front.news');
    }));
});

it('serves the public website by default', function () {
    $this->get('/')->assertOk()->assertSee('beranda');
    $this->get('/en/berita')->assertOk();
    $this->get('/en')->assertOk();
});

it('closes the public website but lets appearance managers keep building it', function () {
    settings()->set('appearance.frontend.mode', 'off');

    $this->get('/')->assertRedirect(route('dk.login'));
    $this->get('/en')->assertRedirect(route('dk.login'));
    $this->get('/berita')->assertNotFound();
    $this->get('/en/berita')->assertNotFound();

    $this->actingAs(makeUser())->get('/berita')->assertNotFound(); // signed in is not enough
    $this->actingAs(makeUser([], ['super-admin']))->get('/berita')->assertOk();
});

it('redirects the public website to the campus site, or treats a missing address as off', function () {
    settings()->set('appearance.frontend.mode', 'redirect');
    $this->get('/berita')->assertNotFound();

    settings()->set('appearance.frontend.redirect_url', 'https://www.kampus.ac.id');
    $this->get('/')->assertRedirect('https://www.kampus.ac.id');
    $this->get('/en/berita')->assertRedirect('https://www.kampus.ac.id');
});

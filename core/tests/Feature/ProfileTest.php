<?php

use Digitalku\Core\Settings\Preferences;
use Digitalku\Core\Users\ProfileForm;
use Digitalku\Core\Users\UserForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('updates personal data but not the username', function () {
    $user = makeUser(['name' => 'Lama', 'username' => 'lama']);
    $this->actingAs($user);

    Livewire::test(ProfileForm::class)
        ->assertSet('data.username', 'lama')
        ->set('data.name', 'Nama Baru')
        ->set('data.username', 'hacked')
        ->set('data.email', 'baru@example.test')
        ->call('submit')->assertHasNoErrors();

    expect($user->fresh())->name->toBe('Nama Baru')->username->toBe('lama')->email->toBe('baru@example.test');
});

it('rejects an email used by someone else', function () {
    makeUser(['email' => 'dipakai@example.test']);
    $this->actingAs(makeUser());

    Livewire::test(ProfileForm::class)->set('data.email', 'dipakai@example.test')->call('submit')->assertHasErrors(['data.email']);
});

it('uploads, replaces and removes the profile photo', function () {
    Storage::fake('public');
    $user = makeUser();
    $this->actingAs($user);

    Livewire::test(ProfileForm::class)->set('uploads.avatar', UploadedFile::fake()->image('a.png'))->call('submit')->assertHasNoErrors();
    $first = $user->fresh()->avatar_path;
    Storage::disk('public')->assertExists($first);

    Livewire::test(ProfileForm::class)->set('uploads.avatar', UploadedFile::fake()->image('b.png'))->call('submit');
    Storage::disk('public')->assertMissing($first);

    Livewire::test(ProfileForm::class)->set('data.remove_avatar', true)->call('submit');
    expect($user->fresh()->avatar_path)->toBeNull();
});

it('stores preferences and falls back to the system default when emptied', function () {
    $user = makeUser();
    $this->actingAs($user);
    $tz = ProfileForm::prefName('general.regional.timezone');

    Livewire::test(ProfileForm::class)->assertSet('data.'.$tz, '')
        ->set('data.'.$tz, 'Asia/Makassar')->set('data.'.ProfileForm::prefName('branding.colors.mode'), 'dark')
        ->call('submit')->assertHasNoErrors();

    expect(preference('general.regional.timezone', $user))->toBe('Asia/Makassar')
        ->and(preference('branding.colors.mode', $user))->toBe('dark');

    Livewire::test(ProfileForm::class)->assertSet('data.'.$tz, 'Asia/Makassar')->set('data.'.$tz, '')->call('submit');
    expect(preference('general.regional.timezone', $user->fresh()))->toBe('Asia/Jakarta');
});

it('rejects unknown preference values', function () {
    $this->actingAs(makeUser());

    Livewire::test(ProfileForm::class)->set('data.'.ProfileForm::prefName('branding.colors.mode'), 'neon')
        ->call('submit')->assertHasErrors(['data.'.ProfileForm::prefName('branding.colors.mode')]);
});

it('does not let the browser change the record being edited', function () {
    $this->actingAs(makeSuperAdmin());

    expect(fn () => Livewire::test(UserForm::class)->set('recordId', 1))->toThrow(Exception::class);
});

it('saves the top bar light/dark toggle as a preference', function () {
    $user = makeUser();
    $this->actingAs($user)->postJson(route('dk.admin.preferences.theme'), ['mode' => 'neon'])->assertUnprocessable();
    $this->postJson(route('dk.admin.preferences.theme'), ['mode' => 'dark'])->assertOk();

    expect(app(Preferences::class)->forUser($user)['branding.colors.mode'] ?? null)->toBe('dark');
    $this->get(route('dk.admin.profile'))->assertSee('dataset.theme', false)->assertSee("let mode = 'dark'", false)->assertSee('themeUrl', false);
});

it('shows profile sections contributed by modules', function () {
    $user = makeUser(['username' => 'sari']);

    $this->actingAs($user)->get(route('dk.admin.profile'))->assertOk()
        ->assertSee('Alpha keys for sari')
        ->assertSee('data-profile-section="alpha-keys"', false)
        ->assertDontSee('data-profile-section="alpha-hidden"', false);
});

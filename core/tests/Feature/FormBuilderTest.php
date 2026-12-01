<?php

use Digitalku\Core\Tests\Fixtures\Forms\KitchenSinkForm;
use Digitalku\Core\Tests\Fixtures\Forms\UserForm;
use Digitalku\Core\Tests\Fixtures\User;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\MediaPicker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    KitchenSinkForm::$saved = null;
    $this->actingAs(makeSuperAdmin(['username' => 'root']));
});

it('renders a drawer form with grid and fields', function () {
    Livewire::test(UserForm::class)
        ->assertSeeHtml('data-dk-drawer="user-form"')
        ->assertSeeHtml('sm:grid-cols-2')
        ->assertSeeHtml('wire:model.blur="data.name"')
        ->assertSee(__('dk::ui.form.create'))
        ->assertSet('data.is_active', true);
});

it('validates in realtime and on submit', function () {
    Livewire::test(UserForm::class)
        ->set('data.username', 'root')->assertHasErrors(['data.username' => 'unique'])
        ->set('data.username', 'budi')->assertHasNoErrors('data.username')
        ->call('submit')->assertHasErrors(['data.name' => 'required', 'data.password' => 'required']);
});

it('creates a record, toasts and closes the drawer', function () {
    Livewire::test(UserForm::class)
        ->set('data.name', 'Budi')->set('data.username', 'budi')->set('data.password', 'Secret123')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertDispatched('dk-toast')
        ->assertDispatched('dk-drawer-close', name: 'user-form')
        ->assertDispatched('dk-form-saved');

    expect(User::where('username', 'budi')->first())->name->toBe('Budi');
});

it('loads a record when the drawer opens and keeps the password when empty', function () {
    $user = makeUser(['name' => 'Ani', 'username' => 'ani']);
    $hash = $user->password;

    Livewire::test(UserForm::class)
        ->call('open', ['id' => $user->id])
        ->assertSet('data.name', 'Ani')->assertSet('data.password', null)
        ->assertSee(__('dk::ui.form.edit'))
        ->set('data.username', 'ani')->assertHasNoErrors('data.username') // ignores itself
        ->set('data.name', 'Ani Lestari')
        ->call('submit')->assertHasNoErrors();

    $user->refresh();
    expect($user->name)->toBe('Ani Lestari')->and($user->password)->toBe($hash);
});

it('handles translatable, conditional, select and multiselect fields', function () {
    settings()->set('language.default.active', ['id', 'en']);

    Livewire::test(KitchenSinkForm::class)
        ->assertSet('data.title', ['id' => null, 'en' => null])
        ->assertSee('Umum')->assertSee('Tampilan')
        ->call('submit')->assertHasErrors(['data.title.id' => 'required', 'data.type' => 'required'])
        ->assertHasNoErrors('data.starts_at') // hidden until type = event
        ->set('data.title.id', 'Judul')->set('data.type', 'event')
        ->call('submit')->assertHasErrors(['data.starts_at' => 'required'])
        ->set('data.type', 'news')->set('data.tags', ['a', 'x'])
        ->call('submit')->assertHasErrors(['data.tags.1'])
        ->set('data.tags', ['b'])->set('data.color', 'red')
        ->call('submit')->assertHasErrors(['data.color'])
        ->set('data.color', '#ff0000')
        ->call('submit')->assertHasNoErrors();

    expect(KitchenSinkForm::$saved)->toMatchArray([
        'title' => ['id' => 'Judul'],
        'type' => 'news',
        'tags' => ['b'],
        'color' => '#ff0000',
    ])->not->toHaveKey('starts_at');
});

it('converts datetimes from the user timezone', function () {
    config(['app.timezone' => 'UTC']);
    settings()->set('general.regional.timezone', 'Asia/Jakarta');

    Livewire::test(KitchenSinkForm::class)
        ->set('data.title.id', 'X')->set('data.type', 'event')->set('data.starts_at', '2026-12-01T09:00')
        ->call('submit')->assertHasNoErrors();

    expect(KitchenSinkForm::$saved['starts_at']->toDateTimeString())->toBe('2026-12-01 02:00:00');
});

it('stores uploaded images', function () {
    Storage::fake('public');

    Livewire::test(KitchenSinkForm::class)
        ->set('uploads.cover', UploadedFile::fake()->create('doc.pdf', 10))->assertHasErrors('uploads.cover')
        ->set('uploads.cover', UploadedFile::fake()->image('cover.png'))->assertHasNoErrors('uploads.cover')
        ->set('data.title.id', 'X')->set('data.type', 'news')
        ->call('submit')->assertHasNoErrors();

    Storage::disk('public')->assertExists(KitchenSinkForm::$saved['cover']);
});

it('shows a field when another field has any of several values', function () {
    $field = Field::text('time')->visibleWhen('frequency', ['daily', 'weekly']);

    expect($field->isVisible(['frequency' => 'daily']))->toBeTrue()
        ->and($field->isVisible(['frequency' => 'weekly']))->toBeTrue()
        ->and($field->isVisible(['frequency' => 'off']))->toBeFalse()
        ->and($field->isVisible([]))->toBeFalse();
});

it('accepts an image chosen from the media picker as a URL', function () {
    app(MediaPicker::class)->register('dk-test-picker');

    Livewire::test(KitchenSinkForm::class)
        ->assertSee(__('dk::ui.form.choose_media'))
        ->set('uploads.cover', 'javascript:alert(1)')->assertHasErrors('uploads.cover')
        ->set('uploads.cover', 'https://cdn.test/media/1/doc.pdf')->assertHasErrors('uploads.cover')
        ->set('uploads.cover', '/storage/media/1/cover.webp')->assertHasNoErrors('uploads.cover')
        ->set('data.title.id', 'X')->set('data.type', 'news')
        ->call('submit')->assertHasNoErrors();

    expect(KitchenSinkForm::$saved['cover'])->toBe('/storage/media/1/cover.webp');
});

it('hides the media picker when none is registered or it is not allowed', function () {
    Livewire::test(KitchenSinkForm::class)->assertDontSee(__('dk::ui.form.choose_media'));

    app(MediaPicker::class)->register('dk-test-picker', fn () => false);
    Livewire::test(KitchenSinkForm::class)->assertDontSee(__('dk::ui.form.choose_media'));

    expect(MediaPicker::isUrl('//evil.test/x.png'))->toBeFalse()
        ->and(MediaPicker::isUrl('https://a.test/x.png'))->toBeTrue()
        ->and(MediaPicker::isUrl('settings/x.png'))->toBeFalse();
});

<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Audit\AuditEntry;
use Digitalku\Core\Settings\Page\SettingsCard;
use Digitalku\Core\Settings\Page\SettingsPage;
use Digitalku\Core\Settings\SettingsTransfer;
use Digitalku\Core\Tests\Fixtures\User;
use Digitalku\Core\UI\MediaPicker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function admin(): User
{
    $user = makeUser([], [PermissionRegistry::ADMIN]);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    return $user;
}

it('shows only categories the user may access', function () {
    $this->actingAs(makeUser())->get(route('dk.admin.settings'))->assertForbidden();

    $this->actingAs(admin())->get(route('dk.admin.settings'))
        ->assertOk()
        ->assertSee(__('dk::settings.general.label'))
        ->assertSee(__('dk::settings.general.identity.name'))
        ->assertSee("selectCategory('email')", false)
        ->assertDontSee("selectCategory('system')", false);
});

it('saves a card and validates it', function () {
    $this->actingAs(admin());

    Livewire::test(SettingsCard::class, ['category' => 'general', 'card' => 'identity'])
        ->assertSet('data.name', 'Digitalku')
        ->set('data.name', '')->call('submit')->assertHasErrors('data.name')
        ->set('data.name', 'Universitas Contoh')->set('data.website', 'bukan url')->call('submit')->assertHasErrors('data.website')
        ->set('data.website', 'https://contoh.ac.id')->call('submit')->assertHasNoErrors()->assertDispatched('dk-toast');

    expect(setting('general.identity.name'))->toBe('Universitas Contoh')
        ->and(setting('general.identity.website'))->toBe('https://contoh.ac.id');
});

it('stores the default as nothing and casts numbers', function () {
    $this->actingAs(makeSuperAdmin())->withSession(['auth.password_confirmed_at' => time()]);

    Livewire::test(SettingsCard::class, ['category' => 'email', 'card' => 'smtp'])
        ->set('data.host', 'smtp.example.test')->set('data.port', '2525')->call('submit')->assertHasNoErrors();

    expect(settings()->stored())->toHaveKey('email.smtp.port', 2525)->not->toHaveKey('email.smtp.encryption');
});

it('keeps a secret when left empty', function () {
    settings()->set('email.smtp.password', 'rahasia');
    $this->actingAs(makeSuperAdmin());

    Livewire::test(SettingsCard::class, ['category' => 'email', 'card' => 'smtp'])
        ->assertSet('data.password', null)
        ->assertSee(__('dk::settings.page.secret_set'))
        ->set('data.host', 'smtp.example.test')->call('submit');

    expect(setting('email.smtp.password'))->toBe('rahasia')->and(setting('email.smtp.host'))->toBe('smtp.example.test');
});

it('asks for the password before saving sensitive categories', function () {
    $this->actingAs(makeSuperAdmin());

    Livewire::test(SettingsCard::class, ['category' => 'system', 'card' => 'retention'])
        ->set('data.audit_days', 30)->call('submit')->assertRedirect(route('dk.password.confirm'));
    expect(setting('system.retention.audit_days'))->toBe(365);

    session(['auth.password_confirmed_at' => time()]);
    Livewire::test(SettingsCard::class, ['category' => 'system', 'card' => 'retention'])
        ->set('data.audit_days', 30)->call('submit')->assertHasNoErrors();
    expect(setting('system.retention.audit_days'))->toBe(30);
});

it('forbids cards outside the user permissions', function () {
    $this->actingAs(admin());

    Livewire::test(SettingsCard::class, ['category' => 'system', 'card' => 'retention'])->assertForbidden();
});

it('resets a card to its defaults', function () {
    settings()->set('general.identity.name', 'Lama');
    $this->actingAs(admin());

    Livewire::test(SettingsCard::class, ['category' => 'general', 'card' => 'identity'])
        ->assertSet('data.name', 'Lama')->call('resetToDefault')->assertSet('data.name', 'Digitalku');

    expect(settings()->stored())->not->toHaveKey('general.identity.name');
});

it('uploads and removes an image', function () {
    Storage::fake('public');
    $this->actingAs(admin());

    Livewire::test(SettingsCard::class, ['category' => 'branding', 'card' => 'logos'])
        ->set('uploads.logo_light', UploadedFile::fake()->image('logo.png'))->call('submit')->assertHasNoErrors();
    expect(setting('branding.logos.logo_light'))->toContain('/storage/settings/');

    Livewire::test(SettingsCard::class, ['category' => 'branding', 'card' => 'logos'])
        ->set('data.__remove_logo_light', true)->call('submit');
    expect(setting('branding.logos.logo_light'))->toBeNull();
});

it('runs card actions', function () {
    $this->actingAs(makeSuperAdmin());

    Livewire::test(SettingsCard::class, ['category' => 'email', 'card' => 'smtp'])
        ->assertSee(__('dk::settings.email.smtp.test'))
        ->call('runAction', 'test')->assertDispatched('dk-toast');
});

it('searches and jumps to a card', function () {
    $this->actingAs(admin());

    Livewire::test(SettingsPage::class)
        ->assertSet('category', 'general')
        ->set('search', 'smtp')->assertSee('SMTP')
        ->call('goTo', 'email', 'smtp', 'host')
        ->assertSet('category', 'email')->assertSet('search', '')
        ->assertDispatched('dk-settings-focus', card: 'smtp', field: 'host')
        ->call('selectCategory', 'system')->assertSet('category', 'email');
});

it('exports only allowed categories and secrets after confirming', function () {
    settings()->set('general.identity.name', 'Kampus');
    settings()->set('email.smtp.password', 'rahasia');
    $this->actingAs(makeSuperAdmin());

    Livewire::test(SettingsPage::class)->set('exportCategories', ['general', 'email'])->call('export')
        ->assertFileDownloaded('settings-'.now()->format('Y-m-d').'.json');

    Livewire::test(SettingsPage::class)->set('exportSecrets', true)->call('export')->assertRedirect(route('dk.password.confirm'));
    expect(AuditEntry::query()->where('event', 'settings.exported')->count())->toBe(1);
});

it('previews and applies an import', function () {
    $this->actingAs(admin());
    $payload = app(SettingsTransfer::class)->export();
    $payload['settings'] = ['general.identity.name' => 'Impor', 'general.identity.website' => 'x', 'system.retention.audit_days' => 10, 'nope.x.y' => 1];
    $file = UploadedFile::fake()->createWithContent('settings.json', json_encode($payload));

    Livewire::test(SettingsPage::class)
        ->set('importFile', $file)
        ->assertSet('importSelected', ['general.identity.name'])
        ->assertSee(__('dk::settings.page.status_forbidden'))
        ->assertSee(__('dk::settings.page.status_invalid'))
        ->set('importSelected', ['general.identity.name', 'system.retention.audit_days'])
        ->call('applyImport')->assertDispatched('dk-settings-reload');

    expect(setting('general.identity.name'))->toBe('Impor')
        ->and(setting('system.retention.audit_days'))->toBe(365)
        ->and(AuditEntry::query()->where('event', 'settings.imported')->first()?->properties['keys'])->toBe(['general.identity.name']);
});

it('rejects files that are not exports', function () {
    $this->actingAs(admin());

    Livewire::test(SettingsPage::class)
        ->set('importFile', UploadedFile::fake()->createWithContent('x.json', '{"a":1}'))
        ->assertHasErrors('importFile');
});

it('stores a logo chosen from the media picker as its URL', function () {
    app(MediaPicker::class)->register('dk-test-picker');
    $this->actingAs(admin());

    Livewire::test(SettingsCard::class, ['category' => 'branding', 'card' => 'logos'])
        ->set('uploads.logo_light', 'https://cdn.test/media/7/logo.png')->call('submit')->assertHasNoErrors();
    expect(setting('branding.logos.logo_light'))->toBe('https://cdn.test/media/7/logo.png');

    Livewire::test(SettingsCard::class, ['category' => 'branding', 'card' => 'logos'])
        ->assertSee('logo.png')->assertSee(__('dk::ui.form.choose_media'));
});

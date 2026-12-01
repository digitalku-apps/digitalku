<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Audit\AuditEntry;
use Digitalku\Core\Settings\Page\SettingsCard;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\Tests\Fixtures\User;
use Digitalku\Core\Theme\CustomCode;
use Digitalku\Core\Theme\CustomCodeHistory;
use Digitalku\Core\Theme\CustomCodeVersion;
use Digitalku\Core\Theme\FrontMenu;
use Digitalku\Core\Theme\HeadRegistry;
use Digitalku\Core\Theme\Theme;
use Digitalku\Core\Theme\ThemeException;
use Digitalku\Core\Theme\ThemeManager;
use Digitalku\Core\Theme\ThemePicker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Route::middleware('web')->group(function () {
        Route::view('/', 'theme::pages.home')->name('home');
        Route::view('/about', 'theme::pages.about')->name('about');
    });
});

afterEach(fn () => File::deleteDirectory(public_path('themes')));

function themes(): ThemeManager
{
    return app(ThemeManager::class);
}

function appearanceAdmin(): User
{
    $user = makeUser([], [PermissionRegistry::ADMIN]);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    return $user;
}

it('discovers and validates themes', function () {
    $all = themes()->all();

    expect(array_keys(themes()->available()))->toBe(['aurora', 'broken-php'])
        ->and($all['no-json'])->toBeInstanceOf(ThemeException::class)
        ->and($all['aurora'])->toBeInstanceOf(Theme::class)
        ->and(themes()->errors($all['aurora']))->toBe([])
        ->and(themes()->errors($all['other-app']))->toContain(__('dk::theme.errors.app', ['app' => 'app-elsewhere']));

    $errors = implode("\n", themes()->errors($all['broken-php']));
    expect($errors)->toContain('^99.0')->toContain('views/layouts/default.blade.php (@php)')->toContain('views/helper.php');
});

it('uses the app views when no theme is active', function () {
    $this->get('/')->assertOk()->assertSee('Fallback home')->assertSee('data-layout="fallback"', false)
        ->assertSee('data-dk-credit', false);
});

it('renders the active theme with options, assets and fallback pages', function () {
    themes()->activate('aurora');
    app(FrontMenu::class)->items('header', fn () => [['label' => 'Beranda', 'url' => url('/')]]);

    $html = $this->get('/')->assertOk()->assertSee('Aurora home image')->assertSee('data-layout="aurora-default"', false)
        ->assertSee('/themes/aurora/css/aurora.css?v=1.2.0')->assertSee('class="menu"', false)->getContent();
    expect(substr_count($html, 'data-dk-credit'))->toBe(1)
        ->and(file_exists(public_path('themes/aurora/css/aurora.css')))->toBeTrue();

    settings()->set('appearance.theme_aurora.hero_style', 'slider');
    $this->get('/')->assertSee('Aurora home slider');

    // page missing in the theme → app view inside the theme layout
    $this->get('/about')->assertOk()->assertSee('Fallback about')->assertSee('data-layout="aurora-default"', false);
    expect(AuditEntry::query()->where('event', 'theme.activated')->exists())->toBeTrue();
});

it('serves assets through the app when not published', function () {
    themes()->activate('aurora');
    File::deleteDirectory(public_path('themes'));

    expect(asset_theme('css/aurora.css'))->toContain('/_theme/aurora/css/aurora.css');
    $this->get('/_theme/aurora/css/aurora.css')->assertOk()->assertHeader('Content-Type', 'text/css; charset=utf-8');
    $this->get('/_theme/aurora/screenshot')->assertOk();
    $this->get('/_theme/aurora/..%2Ftheme.json')->assertNotFound();
    $this->get('/_theme/aurora/../theme.json')->assertNotFound();
    $this->get('/_theme/nope/css/aurora.css')->assertNotFound();
});

it('picks layouts per page', function () {
    themes()->activate('aurora');

    expect(theme_layout())->toBe('theme::layouts.default')
        ->and(theme_layout('landing'))->toBe('theme::layouts.landing')
        ->and(theme_layout('full-width'))->toBe('theme::layouts.default');

    themes()->pageLayout('home', 'landing');
    $this->get('/')->assertSee('data-layout="aurora-landing"', false);
});

it('refuses invalid themes', function () {
    expect(fn () => themes()->activate('broken-php'))->toThrow(ThemeException::class)
        ->and(fn () => themes()->activate('other-app'))->toThrow(ThemeException::class)
        ->and(fn () => themes()->activate('ghost'))->toThrow(ThemeException::class)
        ->and(themes()->activeName())->toBeNull();
});

it('previews a theme only for the admin', function () {
    $this->post(route('dk.admin.theme.preview', 'aurora'))->assertRedirect(route('dk.login'));

    $this->actingAs(makeUser())->post(route('dk.admin.theme.preview', 'aurora'))->assertForbidden();

    $this->actingAs(appearanceAdmin())->post(route('dk.admin.theme.preview', 'aurora'))->assertRedirect(url('/'));
    $this->get('/')->assertSee('Aurora home')->assertSee('data-dk-theme-preview', false);
    expect(themes()->activeName())->toBeNull();

    $this->post(route('dk.admin.theme.preview.stop'))->assertRedirect();
    $this->get('/')->assertSee('Fallback home');

    $this->post(route('dk.admin.theme.preview', 'broken-php'))->assertSessionHasErrors('theme');
});

it('activates from the theme picker and shows the options card', function () {
    $this->actingAs(appearanceAdmin());

    Livewire::test(ThemePicker::class)
        ->assertSee('Aurora')->assertSee(__('dk::theme.invalid'))->assertSee(__('dk::theme.broken', ['folder' => 'no-json']))
        ->call('activate', 'aurora')->assertRedirect(route('dk.admin.settings', ['category' => 'appearance']));

    expect(themes()->activeName())->toBe('aurora');

    $registry = new SettingsRegistry;
    themes()->registerSettings($registry);
    $card = $registry->getCategory('appearance')->getCard('theme_aurora');
    expect($card->label->resolve('id'))->toBe('Opsi theme: Aurora')
        ->and(array_keys($card->fields()))->toBe(['hero_style', 'show_bar'])
        ->and($card->fields()['hero_style']->getOptions())->toBe(['image' => 'image', 'slider' => 'slider']);
});

it('keeps custom code for super admins and the frontend only', function () {
    $this->actingAs(appearanceAdmin());
    Livewire::test(SettingsCard::class, ['category' => 'appearance', 'card' => 'custom_code'])->assertForbidden();

    $this->actingAs(makeSuperAdmin());
    Livewire::test(SettingsCard::class, ['category' => 'appearance', 'card' => 'custom_code'])
        ->set('data.enabled', true)->set('data.css', 'body{color:blue}')->call('submit')
        ->assertRedirect(route('dk.password.confirm'));

    session(['auth.password_confirmed_at' => time()]);
    Livewire::test(SettingsCard::class, ['category' => 'appearance', 'card' => 'custom_code'])
        ->set('data.enabled', true)->set('data.css', 'body{color:blue}')->set('data.js_body', '<script>window.x=1</script>')
        ->call('submit')->assertHasNoErrors();

    expect(CustomCodeVersion::query()->count())->toBe(1);
    $this->get('/')->assertSee('body{color:blue}', false)->assertSee('<script>window.x=1</script>', false);
    $this->get(route('dk.admin.dashboard'))->assertDontSee('body{color:blue}', false);

    $this->artisan('dk:custom-code:disable')->assertSuccessful();
    $this->get('/')->assertDontSee('body{color:blue}', false);
    expect(setting('appearance.custom_code.css'))->toBe('body{color:blue}');
});

it('keeps the last 10 custom code versions and restores one', function () {
    $admin = makeSuperAdmin();
    foreach (range(1, 12) as $i) {
        CustomCode::recordVersion(['css' => "a{z-index:$i}"], $admin->id);
    }
    CustomCode::recordVersion(['css' => 'a{z-index:12}'], $admin->id); // same as last → skipped

    expect(CustomCodeVersion::query()->count())->toBe(10);

    $old = CustomCodeVersion::query()->where('css', 'a{z-index:5}')->firstOrFail();
    $this->actingAs($admin);
    Livewire::test(CustomCodeHistory::class)->call('restore', $old->id)->assertRedirect(route('dk.password.confirm'));

    session(['auth.password_confirmed_at' => time()]);
    Livewire::test(CustomCodeHistory::class)->call('show', $old->id)->assertSee('a{z-index:5}', false)->call('restore', $old->id)->assertDispatched('dk-settings-reload');

    expect(setting('appearance.custom_code.css'))->toBe('a{z-index:5}')
        ->and(CustomCodeVersion::query()->latest('id')->first()->css)->toBe('a{z-index:5}');
});

it('suggests another language on the frontend', function () {
    settings()->set('language.default.active', ['id', 'en', 'ar']);

    $this->get('/')->assertSee('data-dk-locale-suggest', false)->assertSee('هذه الصفحة متاحة باللغة');

    settings()->set('language.default.active', ['id']);
    $this->get('/')->assertDontSee('data-dk-locale-suggest', false);
});

it('warns when an RTL language is active and the theme has no RTL support', function () {
    themes()->activate('aurora');
    settings()->set('language.default.active', ['id', 'ar']);
    $this->actingAs(appearanceAdmin());

    Livewire::test(SettingsCard::class, ['category' => 'language', 'card' => 'default'])
        ->assertSee(__('dk::theme.rtl_warning', ['theme' => 'Aurora EN', 'languages' => 'العربية']));
});

it('renders page meta and extra head tags from modules', function () {
    Route::middleware('web')->get('/news', function () {
        page_meta()->title('Wisuda 2026')->description('<p>Wisuda   angkatan</p> 2026')->noindex();

        return view('theme::pages.home');
    });

    $this->get('/news')->assertOk()
        ->assertSee('<title>Wisuda 2026 · Digitalku</title>', false)
        ->assertSee('<meta name="description" content="Wisuda angkatan 2026">', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

    app()->forgetScopedInstances(); // a new request (scoped per request, like Octane)
    app(HeadRegistry::class)
        ->resolving(fn ($meta) => $meta->description ??= 'Default description')
        ->formatTitleUsing(fn (?string $title, string $site) => $title ? "{$title} | {$site}" : $site)
        ->add('test', fn ($meta) => '<meta property="og:title" content="'.e($meta->title ?? 'none').'">');

    $this->get('/')->assertOk()
        ->assertSee('<title>Digitalku</title>', false)
        ->assertSee('content="Default description"', false)
        ->assertSee('<meta property="og:title" content="none">', false)
        ->assertDontSee('noindex');
});

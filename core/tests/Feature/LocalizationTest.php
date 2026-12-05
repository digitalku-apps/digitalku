<?php

use Digitalku\Core\Audit\AuditEntry;
use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Localization\TranslationCatalog;
use Digitalku\Core\Localization\TranslationOverrides;
use Digitalku\Core\Localization\TranslationsEditor;
use Digitalku\Core\Settings\Preferences;
use Digitalku\Core\Tests\Fixtures\Course;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    settings()->set('language.default.locale', 'id');
    settings()->set('language.default.active', ['id', 'en', 'ar']);
});

it('knows locales, the default and direction', function () {
    expect(Locales::active())->toBe(['id', 'en', 'ar'])
        ->and(Locales::default())->toBe('id')
        ->and(Locales::isRtl('ar'))->toBeTrue()
        ->and(Locales::isRtl('en'))->toBeFalse()
        ->and(Locales::resolve('fr'))->toBe('id')
        ->and(Locales::native('ar'))->toBe('العربية');
});

it('uses the user preference in admin and the default otherwise', function () {
    $user = makeUser();
    $this->actingAs($user)->get('/admin')->assertOk()->assertSee('lang="id"', false);

    $this->post(route('dk.locale.update'), ['locale' => 'ar'])->assertRedirect();
    expect(preference('language.default.locale', $user))->toBe('ar');
    $this->get('/admin')->assertSee('lang="ar"', false)->assertSee('dir="rtl"', false)->assertSee('IBM+Plex+Sans+Arabic', false);

    $this->post(route('dk.locale.update'), ['locale' => 'fr'])->assertStatus(422);
});

it('lets guests pick the language on the login page', function () {
    $this->get(route('dk.login'))->assertSee('lang="id"', false)->assertSee('data-dk-locale-switcher', false);
    $this->post(route('dk.locale.update'), ['locale' => 'en']);
    $this->get(route('dk.login'))->assertSee('lang="en"', false)->assertSee(__('dk::auth.login.title', [], 'en'));
});

it('sends notifications in the recipient language', function () {
    $user = makeUser();
    expect($user->preferredLocale())->toBe('id');
    app(Preferences::class)->set($user, 'language.default.locale', 'en');
    expect($user->fresh()->preferredLocale())->toBe('en');
});

it('prefixes frontend URLs for non-default languages only', function () {
    Route::middleware('web')->group(fn () => Route::dkLocalized(function () {
        Route::get('news/{slug}', fn (string $slug) => app()->getLocale().':'.$slug.'|'.Locales::url('en').'|'.Locales::url('id'))->name('news.show');
    }));

    $this->get('/news/wisuda')->assertOk()->assertSee('id:wisuda|http://localhost/en/news/wisuda|http://localhost/news/wisuda', false);
    $this->get('/en/news/wisuda')->assertOk()->assertSee('en:wisuda', false);
    $this->get('/id/news/wisuda?page=2')->assertRedirect('/news/wisuda?page=2')->assertStatus(301); // default has no prefix
    $this->get('/fr/news/wisuda')->assertNotFound();   // not active
});

it('applies text changes from the database over the files', function () {
    app()->setLocale('en');
    $original = __('dk::menu.users');

    app(TranslationOverrides::class)->set('en', 'dk', 'menu', 'users', 'People');
    expect(__('dk::menu.users'))->toBe('People');

    app(TranslationOverrides::class)->set('en', 'dk', 'menu', 'users', null);
    expect(__('dk::menu.users'))->toBe($original);
});

it('still reads text changes when the cache store is not ready (fresh install)', function () {
    app(TranslationOverrides::class)->set('en', 'dk', 'menu', 'users', 'People');

    $cache = Mockery::mock(Repository::class);
    $cache->shouldReceive('rememberForever')->andThrow(new RuntimeException('no cache table'));
    $overrides = new TranslationOverrides(app('db'), $cache);

    expect($overrides->group('en', 'dk', 'menu'))->toBe(['users' => 'People']);
});

it('edits, filters and reverts texts on the Translations page', function () {
    $this->actingAs(makeSuperAdmin());

    Livewire::test(TranslationsEditor::class)
        ->assertSet('namespace', 'dk')
        ->set('group', 'menu')
        ->assertSee('users')
        ->call('save', 'users', 'en', 'People')
        ->set('filter', 'changed')->assertSee('People')->assertDontSee('data-key="dashboard"', false)
        ->call('revert', 'users', 'en')->assertSee(__('dk::ui.table.empty'));

    expect(app(TranslationOverrides::class)->group('en', 'dk', 'menu'))->toBe([]);
    expect(AuditEntry::query()->where('event', 'translations.updated')->count())->toBe(1);
});

it('shows untranslated texts and blocks editing without permission', function () {
    app(TranslationOverrides::class)->set('ar', 'dk', 'menu', 'users', '');
    $this->actingAs(makeSuperAdmin());
    Livewire::test(TranslationsEditor::class)->set('group', 'menu')->set('filter', 'missing')
        ->assertSee('data-key="users"', false)->assertDontSee('data-key="dashboard"', false);

    $admin = makeUser([], ['admin']);
    $this->actingAs(makeUser());
    Livewire::test(TranslationsEditor::class)->assertForbidden();
});

it('exports and imports translations', function () {
    $file = tempnam(sys_get_temp_dir(), 'dk').'.json';

    $this->artisan('dk:lang:export', ['locale' => 'en', 'file' => $file])->assertSuccessful();
    $data = json_decode(file_get_contents($file), true);
    expect($data['dk::menu.users'])->toBe('Users');

    file_put_contents($file, json_encode(['dk::menu.users' => 'Members', 'dk::menu.dashboard' => 'Dashboard', 'dk::nope.x' => 'y']));
    $this->artisan('dk:lang:import', ['locale' => 'en', 'file' => $file])->assertSuccessful();
    expect(app(TranslationOverrides::class)->group('en', 'dk', 'menu'))->toBe(['users' => 'Members']);

    $this->actingAs(makeSuperAdmin());
    Livewire::test(TranslationsEditor::class)
        ->set('importLocale', 'en')
        ->set('importFile', UploadedFile::fake()->createWithContent('t.json', json_encode(['dk::menu.users' => 'Users'])))
        ->call('import')->assertHasNoErrors();
    expect(app(TranslationOverrides::class)->group('en', 'dk', 'menu'))->toBe([]);

    Livewire::test(TranslationsEditor::class)->call('export', 'en')->assertFileDownloaded('translations-en.json');
});

it('reports missing translations', function () {
    $this->artisan('dk:lang:missing', ['locale' => 'en'])->assertSuccessful();

    app(TranslationOverrides::class)->set('en', 'dk', 'menu', 'users', '');
    $this->artisan('dk:lang:missing', ['locale' => 'en'])->expectsOutputToContain('dk::menu.users')->assertFailed();
    expect(TranslationCatalog::parse('dk::auth.login.title'))->toBe(['dk', 'auth', 'login.title'])
        ->and(TranslationCatalog::parse('auth.failed'))->toBe(['*', 'auth', 'failed']);
});

it('stores translatable content per language with fallback', function () {
    config(['app.fallback_locale' => 'id']);
    $course = Course::create(['name' => ['id' => 'Algoritma', 'en' => 'Algorithms'], 'prodi_id' => 1]);

    app()->setLocale('en');
    expect($course->fresh()->name)->toBe('Algorithms');
    app()->setLocale('ar');
    expect($course->fresh()->name)->toBe('Algoritma');
});

it('shows any filled translation when the current language has none', function () {
    $course = new Course(['name' => ['id' => 'Pengantar']]);

    app()->setLocale('en');
    expect($course->getTranslation('name', 'en'))->toBe('Pengantar');
});

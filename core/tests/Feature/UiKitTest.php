<?php

use Digitalku\Core\Branding\BrandStyles;
use Digitalku\Core\Settings\Preferences;
use Digitalku\Core\UI\Banner;
use Digitalku\Core\UI\BannerRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

uses(RefreshDatabase::class);

it('renders brand CSS variables from settings', function () {
    settings()->set('branding.colors.primary', '#7c3aed');
    settings()->set('branding.fonts.body', 'Inter');

    $css = app(BrandStyles::class)->css();

    expect($css)->toContain('--dk-primary-500:', '#7c3aed', '--dk-secondary-50:', '--dk-gray-950:', '--dk-primary-fg:#ffffff', '"Inter"')
        ->and(app(BrandStyles::class)->fontUrl())->toContain('family=Inter');
});

it('renders buttons as links or buttons', function () {
    expect(Blade::render('<x-dk::button href="/x" icon="plus">Add</x-dk::button>'))->toContain('<a href="/x"', '<svg', 'Add')
        ->and(Blade::render('<x-dk::button type="submit" variant="danger">Del</x-dk::button>'))->toContain('<button type="submit"', 'bg-danger-600');
});

it('shows validation errors on inputs', function () {
    view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag(['email' => 'Email wajib diisi.'])));
    $html = Blade::render('<x-dk::input name="email" label="Email" />');

    expect($html)->toContain('Email wajib diisi.', 'aria-invalid="true"', 'dk-input-invalid', 'for="dk-email"');
});

it('falls back to a default icon for unknown names', function () {
    expect(Blade::render('<x-dk::icon name="does-not-exist" />'))->toContain('<svg');
});

it('renders a drawer bound to its name', function () {
    $html = Blade::render('<x-dk::drawer name="user-edit" title="Edit">Body<x-slot:footer>F</x-slot:footer></x-dk::drawer>');

    // object syntax: a string :style would wipe x-show's display:none
    expect($html)->toContain('dkDrawer(', 'user-edit', 'end-0', 'Edit', 'Body', '{ zIndex: 60 + level * 10 }');
});

it('renders the admin dashboard with menu, credit and direction', function () {
    $this->actingAs(makeUser())->get('/admin')
        ->assertOk()
        ->assertSee('dir="ltr"', false)
        ->assertSee('Powered by', false)
        ->assertSee('https://www.digitalku.com', false)
        ->assertSee(__('dk::menu.dashboard'));
});

it('renders right-to-left for Arabic', function () {
    settings()->set('language.default.active', ['id', 'en', 'ar']);
    $user = makeUser();
    app(Preferences::class)->set($user, 'language.default.locale', 'ar');

    $this->actingAs($user)->get('/admin')->assertOk()->assertSee('dir="rtl"', false);
});

it('shows system banners in priority order', function () {
    app(BannerRegistry::class)
        ->add('demo', fn () => new Banner('Mode demo aktif', 'info'), 40)
        ->add('impersonate', fn () => new Banner('Anda masuk sebagai Budi', 'danger', 'Kembali', '/back'), 10)
        ->add('hidden', fn () => null);

    $this->actingAs(makeUser())->get('/admin')->assertOk()->assertSeeInOrder(['Anda masuk sebagai Budi', 'Mode demo aktif']);
});

it('compiles the component showcase', function () {
    expect(view('dk::admin.dev-ui')->render())->toContain('UI Kit', 'demo-2');
});

it('does not expose the component showcase outside local', function () {
    $this->actingAs(makeUser())->get('/admin/dev/ui')->assertNotFound();
});

it('does not use @js inside component tag attributes (Blade leaves it uncompiled there)', function () {
    $offenders = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2).'/resources/views'));
    foreach ($files as $file) {
        if (str_ends_with($file->getFilename(), '.blade.php') && preg_match('/<x-[\w:.\-]+\s(?:[^>"]|"[^"]*")*?"[^"]*@js\(/s', (string) file_get_contents($file->getPathname()))) {
            $offenders[] = $file->getFilename();
        }
    }

    expect($offenders)->toBe([]);
});

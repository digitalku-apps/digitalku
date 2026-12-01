<?php

use Digitalku\Core\Dashboard\Widget;
use Digitalku\Core\Dashboard\WidgetRegistry;
use Digitalku\Core\Support\HtmlSanitizer;
use Digitalku\Core\UI\Commands\Command;
use Digitalku\Core\UI\Commands\CommandRegistry;
use Digitalku\Core\UI\Form\Field;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

it('sanitizes rich text with an allowlist', function () {
    $html = HtmlSanitizer::clean(
        '<h2 style="text-align: center; color: red" onclick="x()">Hi</h2><script>alert(1)</script>'
        .'<p><a href="javascript:alert(1)">bad</a> <a href="https://ok.test">ok</a><img src="/a.png" onerror="x()"><span style="color:red">kept</span></p>'
        .'<div data-youtube-video=""><iframe src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"></iframe></div>'
        .'<iframe src="https://evil.test/x"></iframe>'
    );

    expect($html)
        ->toContain('<h2 style="text-align: center">Hi</h2>', 'href="https://ok.test"', 'rel="noopener noreferrer nofollow"', '<img src="/a.png" />', 'kept', 'youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->not->toContain('script', 'onclick', 'onerror', 'javascript:', 'color', 'evil.test');
    expect(HtmlSanitizer::clean('  '))->toBe('');
});

it('sanitizes editor fields when saving', function () {
    expect(Field::editor('body')->dehydrate('<p>ok</p><script>x</script>'))->toBe('<p>ok</p>')
        ->and(Field::editor('body')->dehydrate('<script>x</script>'))->toBeNull();
});

it('renders the editor and chart components', function () {
    expect(Blade::render('<x-dk::editor name="body" value="<p>Hi</p>" />'))->toContain('dkEditor(', 'name="body"', 'role="toolbar"')
        ->and(Blade::render('<x-dk::chart type="bar" :labels="[\'A\']" :series="[[\'name\' => \'S\', \'data\' => [1]]]" />'))->toContain('dkChart(', '<canvas', 'height: 280px');
});

it('answers command palette queries from menu, actions and custom sources', function () {
    app(CommandRegistry::class)->source('students', fn (string $q) => $q === '2401'
        ? [new Command('Budi (2401)', 'Mahasiswa', '/students/1')] : []);

    $this->actingAs(makeSuperAdmin());

    $this->getJson(route('dk.admin.command-palette', ['q' => '']))->assertOk()
        ->assertJsonFragment(['title' => __('dk::menu.dashboard')])
        ->assertJsonFragment(['event' => 'dk-toggle-dark']);

    $this->getJson(route('dk.admin.command-palette', ['q' => '2401']))->assertOk()
        ->assertJsonFragment(['title' => 'Budi (2401)', 'url' => '/students/1'])
        ->assertJsonMissing(['title' => __('dk::menu.dashboard')]);
});

it('filters palette menu results by permission', function () {
    $this->actingAs(makeUser());

    $titles = collect($this->getJson(route('dk.admin.command-palette'))->json('results'))->pluck('title');
    expect($titles)->toContain(__('dk::menu.dashboard'))->not->toContain(__('dk::menu.users'));
});

it('renders dashboard widgets by permission and order', function () {
    $registry = app(WidgetRegistry::class);
    $registry->add(Widget::make('stats')->view('dk::widgets.welcome')->width(2)->order(10));
    $registry->widget('secret')->view('dk::widgets.welcome')->can('core.users.view');

    $user = makeUser(['name' => 'Budi']);
    expect(array_map(fn ($w) => $w->key, $registry->forUser($user)))->toBe(['core.welcome', 'stats']);

    $this->actingAs($user)->get('/admin')->assertOk()
        ->assertSee('data-widget="core.welcome"', false)->assertSee('data-widget="stats"', false)
        ->assertDontSee('data-widget="secret"', false)->assertSee('Budi');
});

it('includes the command palette and shortcuts on admin pages', function () {
    $this->actingAs(makeUser())->get('/admin')->assertOk()
        ->assertSee('dkPalette(', false)->assertSee('data-dk-drawer="dk-shortcuts"', false)->assertSee('id="dk-logout-form"', false);
});

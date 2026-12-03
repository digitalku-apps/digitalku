<?php

use Digitalku\Core\Settings\Preferences;
use Digitalku\Core\Tests\Fixtures\Tables\UsersTable;
use Digitalku\Core\Tests\Fixtures\User;
use Digitalku\Core\UI\Table\ExportSource;
use Digitalku\Core\UI\Table\TableExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    UsersTable::$hiddenId = null;
    UsersTable::$fourthAction = false;
    $this->admin = makeSuperAdmin(['name' => 'Zed Admin', 'username' => 'zed']);
    $this->actingAs($this->admin);
    makeUser(['name' => 'Budi Santoso', 'username' => 'budi'], ['admin']);
    makeUser(['name' => 'Ani Lestari', 'username' => 'ani', 'is_active' => false], ['user']);
});

it('renders rows, labels, badges and actions', function () {
    Livewire::test(UsersTable::class)
        ->assertSee(['Name', 'Budi Santoso', 'Ani Lestari', 'Peran', 'admin'])
        ->assertSeeHtml('/users/')
        ->assertSeeHtml('dk-drawer-open')
        ->assertDontSee('user1@example.test'); // email column hidden by default
});

it('searches own columns and relations case-insensitively', function () {
    Livewire::test(UsersTable::class)
        ->set('search', 'BUDI')->assertSee('Budi Santoso')->assertDontSee('Ani Lestari')
        ->set('search', 'super-admin')->assertSee('Zed Admin')->assertDontSee('Budi Santoso');
});

it('filters with quick and advanced filters and shows chips', function () {
    Livewire::test(UsersTable::class)
        ->set('filters.is_active', '0')->assertSee('Ani Lestari')->assertDontSee('Budi Santoso')->assertSee('Aktif: '.__('dk::ui.no'))
        ->call('removeFilter', 'is_active')->assertSee('Budi Santoso')
        ->set('filters.roles__name', 'admin')->assertSee('Budi Santoso')->assertDontSee('Ani Lestari')
        ->call('resetFilters')->assertSet('filters', []);
});

it('sorts only sortable columns', function () {
    Livewire::test(UsersTable::class)
        ->call('sortBy', 'name')->assertSet('sort', 'name')->assertSeeInOrder(['Ani Lestari', 'Budi Santoso', 'Zed Admin'])
        ->call('sortBy', 'name')->assertSet('direction', 'desc')->assertSeeInOrder(['Zed Admin', 'Budi Santoso', 'Ani Lestari'])
        ->call('sortBy', 'roles.name')->assertSet('sort', 'name');
});

it('paginates and resets the page when searching', function () {
    foreach (range(1, 12) as $i) {
        makeUser(['name' => sprintf('Extra %02d', $i)]);
    }

    Livewire::test(UsersTable::class)
        ->set('perPage', 10)->call('sortBy', 'name')
        ->assertSee('Extra 07')->assertDontSee('Zed Admin')
        ->call('gotoPage', 2)->assertSee('Zed Admin')
        ->set('search', 'Extra')->assertSet('paginators.page', 1)
        ->set('perPage', 999)->assertSet('perPage', 15);
});

it('remembers hidden columns per user', function () {
    Livewire::test(UsersTable::class)->call('toggleColumn', 'email')->assertSee('@example.test')
        ->call('toggleColumn', 'username');

    expect(app(Preferences::class)->ui($this->admin, 'table.users_table.hidden'))->toBe(['username']);
    Livewire::test(UsersTable::class)->assertSet('hiddenColumns', ['username']);
});

it('runs row actions within the data scope', function () {
    $ani = User::where('username', 'budi')->first();

    Livewire::test(UsersTable::class)->call('runAction', 'deactivate', $ani->id);
    expect($ani->fresh()->is_active)->toBeFalse();

    UsersTable::$hiddenId = $ani->id;
    Livewire::test(UsersTable::class)->call('runAction', 'deactivate', $ani->id)->assertStatus(404);
});

it('puts more than three row actions into one menu', function () {
    Livewire::test(UsersTable::class)->assertDontSeeHtml('data-row-menu');

    UsersTable::$fourthAction = true;
    Livewire::test(UsersTable::class)->assertSeeHtml('data-row-menu')->assertSeeHtml('role="menuitem"')
        ->assertSee('Reset sandi')->assertSeeHtml('dk-drawer-open');
});

it('hides actions the user may not run', function () {
    $this->actingAs(makeUser());

    Livewire::test(UsersTable::class)->assertDontSeeHtml('dk-drawer-open');
});

it('runs bulk actions on selected rows', function () {
    $ani = User::where('username', 'ani')->first();

    Livewire::test(UsersTable::class)
        ->set('selected', [(string) $ani->id])->assertSee(__('dk::ui.table.selected', ['count' => 1]))
        ->call('runBulkAction', 'activate')->assertSet('selected', []);

    expect($ani->fresh()->is_active)->toBeTrue();
});

it('keeps state in the URL', function () {
    Livewire::withQueryParams(['q' => 'ani', 'f' => ['is_active' => '0']])
        ->test(UsersTable::class)
        ->assertSet('search', 'ani')->assertSee('Ani Lestari')->assertDontSee('Budi Santoso');
});

it('offers export only when an exporter is registered, with the rows as shown', function () {
    Livewire::test(UsersTable::class)->assertDontSee(__('dk::ui.table.export'))->call('runExport', 'csv')->assertForbidden();

    $captured = null;
    app(TableExporter::class)->register(['csv'], function ($source, $format) use (&$captured) {
        $captured = $source;

        return null;
    });

    Livewire::test(UsersTable::class)->assertSee(__('dk::ui.table.export'))
        ->set('search', 'budi')->call('runExport', 'csv');

    expect($captured->headings())->toBe(['Name', 'Username', 'Peran', 'Aktif'])
        ->and($captured->query()->get()->map(fn ($u) => $captured->row($u))->all())->toBe([['Budi Santoso', 'budi', 'admin', 'Yes']])
        ->and($captured->state['search'])->toBe('budi');

    $restored = ExportSource::restore(UsersTable::class, $captured->state);
    expect($restored->query()->count())->toBe(1);
    Livewire::test(UsersTable::class)->call('runExport', 'pdf')->assertNotFound();
});

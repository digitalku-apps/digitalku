<?php

use Digitalku\Core\Tests\Fixtures\Tables\UsersTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('has a help button on every admin page and marks the shared features', function () {
    $this->actingAs(makeSuperAdmin())->get(route('dk.admin.users.index'))->assertOk()
        ->assertSee('data-help-start', false)
        ->assertSee(__('dk::help.button'))
        ->assertSee('data-help="'.__('dk::help.menu').'"', false)
        ->assertSee('data-help="'.__('dk::help.palette').'"', false)
        ->assertSee('data-help="'.__('dk::help.account').'"', false)
        ->assertSee('data-help-title="', false);
});

it('marks the table features for the help tour, row actions only on the first row', function () {
    $this->actingAs(makeSuperAdmin());
    makeUser(['name' => 'Budi']);

    $html = Livewire::test(UsersTable::class)->html();
    expect($html)->toContain('data-help="'.__('dk::help.search').'"')
        ->toContain('data-help="'.__('dk::help.columns').'"')
        ->toContain('data-help="'.__('dk::help.pagination').'"')
        ->and(substr_count($html, 'data-help="'.__('dk::help.row_actions').'"'))->toBe(1);
});

it('has the same help texts in every language', function () {
    $keys = fn (string $locale) => array_keys(require dirname(__DIR__, 2)."/lang/{$locale}/help.php");
    expect($keys('en'))->toBe($keys('id'))->toBe($keys('ar'));
});

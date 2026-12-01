<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Access\Scopes\DataScopes;
use Digitalku\Core\Access\Scopes\ScopeRegistry;
use Digitalku\Core\Tests\Fixtures\Enrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    app(PermissionRegistry::class)
        ->role('kaprodi', 'Kaprodi')->role('dekan', 'Dekan')->role('mahasiswa', 'Mahasiswa')->role('staf', 'Staf');
    app(PermissionRegistry::class)->sync();

    app(ScopeRegistry::class)->type('prodi', 'Prodi')->options(fn () => [1 => 'Informatika', 2 => 'Sipil', 3 => 'Akuntansi']);
    app(ScopeRegistry::class)->type('fakultas', 'Fakultas')->options(fn () => [10 => 'Teknik', 20 => 'Ekonomi'])
        ->expandsTo('prodi', fn (array $ids) => array_merge(in_array(10, $ids) ? [1, 2] : [], in_array(20, $ids) ? [3] : []));

    $this->student = makeUser(['username' => 'mhs']);
    foreach ([[1, 'IF-A', $this->student->id], [1, 'IF-B', null], [2, 'SI-A', null], [3, 'AK-A', null]] as [$prodi, $name, $owner]) {
        Enrollment::withoutDataScope()->getModel()->newQuery()->withoutGlobalScopes()->insert(['prodi_id' => $prodi, 'name' => $name, 'user_id' => $owner]);
    }
});

function names(): array
{
    return Enrollment::query()->orderBy('name')->pluck('name')->all();
}

it('does not restrict guests, super admins or roles without scopes', function () {
    expect(names())->toHaveCount(4);

    $this->actingAs(makeSuperAdmin());
    expect(names())->toHaveCount(4);

    $this->actingAs(makeUser([], ['staf']));
    expect(names())->toHaveCount(4);
});

it('restricts by an assigned scope', function () {
    $user = makeUser([], ['kaprodi']);
    app(DataScopes::class)->set($user, 'kaprodi', ['prodi' => [1]]);

    $this->actingAs($user);
    expect(names())->toBe(['IF-A', 'IF-B']);
});

it('expands hierarchical scopes', function () {
    $user = makeUser([], ['dekan']);
    app(DataScopes::class)->set($user, 'dekan', ['fakultas' => [10]]);

    $this->actingAs($user);
    expect(names())->toBe(['IF-A', 'IF-B', 'SI-A']);
});

it('limits self scope to own records and ignores the base user role', function () {
    $this->student->assignRole(['mahasiswa', PermissionRegistry::USER]);
    app(DataScopes::class)->set($this->student, 'mahasiswa', [ScopeRegistry::SELF => []]);

    $this->actingAs($this->student);
    expect(names())->toBe(['IF-A']);
});

it('unions scopes across roles and lifts them when one role is unrestricted', function () {
    $user = makeUser([], ['kaprodi', 'dekan']);
    app(DataScopes::class)->set($user, 'kaprodi', ['prodi' => [3]]);
    app(DataScopes::class)->set($user, 'dekan', ['prodi' => [2]]);

    $this->actingAs($user);
    expect(names())->toBe(['AK-A', 'SI-A']);

    $user->assignRole('staf');
    app(DataScopes::class)->flush();
    expect(names())->toHaveCount(4);
});

it('checks single records for policies and can be bypassed', function () {
    $user = makeUser([], ['kaprodi']);
    app(DataScopes::class)->set($user, 'kaprodi', ['prodi' => [2]]);
    $this->actingAs($user);

    $ak = Enrollment::withoutDataScope()->where('name', 'AK-A')->first();
    expect($ak->isWithinDataScope($user))->toBeFalse()
        ->and(Enrollment::withoutDataScope()->count())->toBe(4);
});

it('prunes scopes of removed roles and assigns roles from the CLI', function () {
    $user = makeUser(['username' => 'ani'], ['kaprodi']);
    app(DataScopes::class)->set($user, 'kaprodi', ['prodi' => [1]]);
    $user->removeRole('kaprodi');
    app(DataScopes::class)->prune($user);
    expect(app(DataScopes::class)->assignments($user))->toBe([]);

    $this->artisan('dk:role:assign', ['username' => 'ani', 'role' => 'dekan'])->assertSuccessful();
    $this->artisan('dk:role:assign', ['username' => 'ani', 'role' => 'nope'])->assertFailed();
    expect($user->fresh()->hasRole('dekan'))->toBeTrue();
});

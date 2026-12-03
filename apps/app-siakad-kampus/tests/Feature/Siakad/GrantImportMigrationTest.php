<?php

use Digitalku\Core\Access\PermissionRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('gives BAAK the import permission on installs made before import existed', function () {
    app(PermissionRegistry::class)->sync();
    $baak = Role::findByName('baak', 'web');
    $baak->revokePermissionTo('import-export.imports.create'); // as on an older install

    (require base_path('app/Siakad/database/migrations/2026_12_03_000400_grant_import_to_baak.php'))->up();

    expect($baak->fresh()->hasPermissionTo('import-export.imports.create'))->toBeTrue()
        ->and(Role::findByName('kaprodi', 'web')->hasPermissionTo('import-export.imports.create'))->toBeFalse();
});

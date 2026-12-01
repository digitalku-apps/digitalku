<?php

use Digitalku\Modules\Backup\BackupManager;
use Digitalku\Modules\Backup\BackupRecord;
use Digitalku\Modules\Backup\BackupsTable;
use Livewire\Livewire;

beforeEach(fn () => settings()->set('general.identity.name', 'Universitas Contoh'));

it('runs, downloads and restores backups from the page', function () {
    $this->actingAs($admin = makeUser('root', superAdmin: true));

    $this->get(route('dk.backup.admin.index'))->assertOk()->assertSee(__('backup::backup.actions.run'));
    $this->post(route('dk.backup.admin.run'), ['type' => 'full', 'disks' => ['local']])
        ->assertRedirect(route('dk.backup.admin.index'))->assertSessionHas('dk.toast.type', 'success');
    $record = BackupRecord::query()->firstOrFail();

    $this->get(route('dk.backup.admin.download', $record))->assertRedirect(route('dk.password.confirm'));
    session()->put('auth.password_confirmed_at', now()->getTimestamp());
    $this->get(route('dk.backup.admin.download', $record))->assertOk()->assertDownload($record->path);

    $this->post(route('dk.backup.admin.restore', $record), ['parts' => ['database'], 'confirm_name' => 'Salah'])
        ->assertSessionHas('dk-backup.error', __('backup::backup.errors.name'));
    $this->post(route('dk.backup.admin.restore', $record), ['parts' => ['database', 'files'], 'confirm_name' => 'Universitas Contoh'])
        ->assertSessionHas('dk.toast.type', 'success');

    expect(BackupRecord::query()->count())->toBe(2);
});

it('deletes a backup from the table after password confirmation', function () {
    $this->actingAs(makeUser('root', superAdmin: true));
    $record = app(BackupManager::class)->run('database');

    Livewire::test(BackupsTable::class)->call('runAction', 'delete', $record->id)->assertRedirect(route('dk.password.confirm'));
    session()->put('auth.password_confirmed_at', now()->getTimestamp());
    Livewire::test(BackupsTable::class)->assertSee($record->path === null ? '' : __('backup::backup.types.database'))
        ->call('runAction', 'delete', $record->id)->assertDispatched('dk-toast');

    expect(BackupRecord::query()->count())->toBe(0);
});

it('is for super admins only', function () {
    $this->actingAs(makeUser('plain'))->get(route('dk.backup.admin.index'))->assertForbidden();
});

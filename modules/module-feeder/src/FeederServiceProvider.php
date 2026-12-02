<?php

declare(strict_types=1);

namespace Digitalku\Modules\Feeder;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Modules\Feeder\Livewire\FeederPage;
use Digitalku\Modules\Feeder\Livewire\RunLog;
use Livewire\Livewire;

/**
 * Neo Feeder PDDikti: connection settings (password encrypted), staged queued
 * sync of the entities apps register (FeederEntity::TAG), per-row log, dry run.
 * Only admins (and roles the app grants feeder.* to, e.g. BAAK).
 */
class FeederServiceProvider extends ModuleServiceProvider
{
    public function name(): string
    {
        return 'feeder';
    }

    public function register(): void
    {
        parent::register();
        $this->app->singleton(FeederClient::class);
        $this->app->singleton(Sync::class);
    }

    public function boot(): void
    {
        parent::boot();
        Livewire::component('dk-feeder-page', FeederPage::class);
        Livewire::component('dk-feeder-run-log', RunLog::class);
    }

    public function permissions(PermissionRegistry $permissions): void
    {
        $permissions->group('feeder', 'feeder::feeder.permissions.group')
            ->resource('sync', ['view', 'run', 'settings'], 'feeder::feeder.permissions.sync');
        $permissions->grant(PermissionRegistry::ADMIN, 'feeder.*');
    }

    public function menus(MenuRegistry $menu): void
    {
        $menu->item('feeder')->label('feeder::feeder.menu')->route('dk.feeder.admin.index')
            ->icon('cloud-upload')->can('feeder.sync.view')->group('system')->order(40);
    }

    public function settings(SettingsRegistry $settings): void
    {
        $l = fn (string $key) => "feeder::feeder.settings.{$key}";

        $settings->category('feeder', $l('label'))->icon('cloud-upload')->order(60)->permission('feeder.sync.settings')
            ->card('connection', $l('connection.label'), function (Card $c) use ($l) {
                $c->description($l('connection.description'));
                $c->url('url')->label($l('connection.url'))->help($l('connection.url_help'))->rules('nullable|url|max:255');
                $c->text('username')->label($l('connection.username'))->rules('nullable|string|max:100');
                $c->secret('password')->label($l('connection.password'))->rules('nullable|string|max:255');
                $c->keywords(['feeder', 'pddikti', 'neo feeder', 'sinkron']);
            })
            ->card('mapping', $l('mapping.label'), function (Card $c) use ($l) {
                $c->text('id_wilayah')->label($l('mapping.id_wilayah'))->help($l('mapping.id_wilayah_help'))->default('000000')->rules('required|string|max:10');
            });
    }
}

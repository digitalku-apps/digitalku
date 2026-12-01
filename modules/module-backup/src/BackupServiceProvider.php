<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Health\HealthRegistry;
use Digitalku\Core\Health\Result;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Notifications\NotificationRegistry;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Modules\Updater\Contracts\BackupDriver;
use Illuminate\Console\Scheduling\Schedule;
use Livewire\Livewire;
use Throwable;

class BackupServiceProvider extends ModuleServiceProvider
{
    public const WEEKDAYS = [1, 2, 3, 4, 5, 6, 0];

    public function name(): string
    {
        return 'backup';
    }

    public function register(): void
    {
        parent::register();

        $this->app->singleton(BackupManager::class);

        // Full backup before every update when module-updater is installed.
        if (interface_exists(BackupDriver::class)) {
            $this->app->bind(BackupDriver::class, UpdaterBackupDriver::class);
        }
    }

    public function boot(): void
    {
        parent::boot();

        Livewire::component('dk-backups-table', BackupsTable::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                Console\RunCommand::class,
                Console\ListCommand::class,
                Console\RestoreCommand::class,
                Console\PruneCommand::class,
            ]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            try {
                $frequency = (string) setting('system.backup.frequency', 'off');
                $time = (string) setting('system.backup.time', '01:00');
                $time = preg_match('/^\d{2}:\d{2}$/', $time) ? $time : '01:00';
            } catch (Throwable) {
                return; // not installed yet
            }
            $event = $schedule->command('dk:backup:run --scheduled');
            match ($frequency) {
                'daily' => $event->dailyAt($time),
                'weekly' => $event->weeklyOn((int) setting('system.backup.weekday', 0), $time),
                default => $event->when(fn () => false),
            };
        });
    }

    public function permissions(PermissionRegistry $permissions): void
    {
        // Super Admin only by default (spec 09 §4).
        $permissions->group('backup', 'backup::backup.permissions.group')
            ->resource('backups', ['view', 'create', 'download', 'delete', 'restore'], 'backup::backup.permissions.backups');
    }

    public function menus(MenuRegistry $menu): void
    {
        $menu->item('backups')->label('backup::backup.menu')->route('dk.backup.admin.index')
            ->can('backup.backups.view')->parent('tools')->order(35);
    }

    public function notifications(NotificationRegistry $notifications): void
    {
        $notifications->type('backup.failed', 'backup::backup.notification.type')
            ->description('backup::backup.notification.type_help')->group('system');
    }

    public function settings(SettingsRegistry $settings): void
    {
        $settings->category('system', 'dk::settings.system.label')->card('backup', 'backup::backup.settings.label', function (Card $c) {
            $l = fn (string $key) => "backup::backup.settings.{$key}";
            $c->description($l('description'));
            $c->multiselect('disks')->label($l('disks'))->help($l('disks_help'))->default([Disks::LOCAL])
                ->options(fn () => Disks::options())->rules('required|array|min:1');
            $c->radio('frequency')->label($l('frequency'))->default('off')
                ->options(fn () => collect(['off', 'daily', 'weekly'])->mapWithKeys(fn ($f) => [$f => __('backup::backup.frequencies.'.$f)])->all())
                ->rules('required|in:off,daily,weekly');
            $c->text('time')->label($l('time'))->default('01:00')->visibleWhen('frequency', ['daily', 'weekly'])->rules('nullable|date_format:H:i');
            $c->select('weekday')->label($l('weekday'))->default(0)->visibleWhen('frequency', 'weekly')
                ->options(fn () => collect(self::WEEKDAYS)->mapWithKeys(fn ($d) => [$d => now()->startOfWeek()->addDays(($d + 6) % 7)->isoFormat('dddd')])->all())
                ->rules('nullable|integer|between:0,6');
            $c->select('scheduled_type')->label($l('scheduled_type'))->default('full')->visibleWhen('frequency', ['daily', 'weekly'])
                ->options(fn () => collect(BackupRecord::TYPES)->mapWithKeys(fn ($t) => [$t => __('backup::backup.types.'.$t)])->all())
                ->rules('nullable|in:'.implode(',', BackupRecord::TYPES));
            $c->number('keep')->label($l('keep'))->default(7)->rules('required|integer|min:1|max:1000');
            $c->number('days')->label($l('days'))->help($l('days_help'))->default(0)->rules('required|integer|min:0|max:3650');
            $c->toggle('include_env')->label($l('include_env'))->help($l('include_env_help'))->default(false);
            $c->toggle('encrypt')->label($l('encrypt'))->help($l('encrypt_help'))->default(false);
            $c->secret('password')->label($l('password'))->visibleWhen('encrypt', true)->rules('nullable|string|min:8|max:255');
            $c->radio('method')->label($l('method'))->default('auto')
                ->options(fn () => ['auto' => __($l('method_auto')), 'php' => __($l('method_php'))])->rules('required|in:auto,php');
            $c->keywords(['backup', 'cadangan', 'restore', 's3', 'r2', 'jadwal']);
        });
    }

    public function health(HealthRegistry $health): void
    {
        $health->group('backup', 'backup::backup.health.group', 70)
            ->check('backup', 'backup', 'backup::backup.health.check', function (): Result {
                $manager = app(BackupManager::class);
                $method = __('backup::backup.methods.'.$manager->dumpMethod());
                $last = $manager->lastSuccess();
                $url = route('dk.backup.admin.index');
                if ($last === null || $last->created_at === null) {
                    return Result::warning(__('backup::backup.health.never'), $method, $url);
                }
                $age = __('backup::backup.health.last', ['time' => $last->created_at->diffForHumans(), 'method' => $method]);
                $limit = match ((string) setting('system.backup.frequency', 'off')) {
                    'daily' => 2, 'weekly' => 8, default => null,
                };
                if ($limit !== null && $last->created_at->lt(now()->subDays($limit))) {
                    return Result::failed($age, __('backup::backup.health.late'), $url);
                }

                return Result::ok($age);
            });
    }
}

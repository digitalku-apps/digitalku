<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup\Tests;

use BladeUI\Icons\BladeIconsServiceProvider;
use Digitalku\Core\CoreServiceProvider;
use Illuminate\Support\Facades\File;
use Livewire\LivewireServiceProvider;
use MallardDuck\LucideIcons\BladeLucideIconsServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\Permission\PermissionServiceProvider;

abstract class TestCase extends Orchestra
{
    protected string $dbFile;

    protected function setUp(): void
    {
        // A database file (not :memory:): restore drops and recreates tables.
        $this->dbFile = sys_get_temp_dir().'/dk-backup-test-'.getmypid().'.sqlite';
        if (is_file($this->dbFile)) {
            unlink($this->dbFile);
        }
        touch($this->dbFile);
        parent::setUp();
        $this->withoutVite();
        $this->cleanFiles();
        File::put(base_path('app.json'), json_encode(['name' => 'app-test', 'version' => '1.0.0']));
        File::ensureDirectoryExists(storage_path('app/private'));
        File::put(storage_path('app/private/report.txt'), 'original');
    }

    protected function tearDown(): void
    {
        $this->cleanFiles();
        File::delete(base_path('app.json'));
        parent::tearDown();
        if (is_file($this->dbFile)) {
            unlink($this->dbFile);
        }
    }

    protected function getPackageProviders($app): array
    {
        return [
            PermissionServiceProvider::class,
            LivewireServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeLucideIconsServiceProvider::class,
            CoreServiceProvider::class,
        ];
    }

    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('dk.modules.paths', [dirname(__DIR__)]);
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('auth.providers.users.model', Fixtures\User::class);
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', match (getenv('DK_TEST_DB') ?: 'sqlite') {
            // DK_TEST_DB=mysql|pgsql runs the suite against a real server (DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD).
            'mysql', 'mariadb', 'pgsql' => array_merge($app['config']->get('database.connections.'.getenv('DK_TEST_DB')), [
                'host' => getenv('DB_HOST') ?: '127.0.0.1', 'port' => getenv('DB_PORT') ?: null, 'database' => getenv('DB_DATABASE') ?: 'testing',
                'username' => getenv('DB_USERNAME') ?: 'root', 'password' => getenv('DB_PASSWORD') ?: '',
            ]),
            default => ['driver' => 'sqlite', 'database' => $this->dbFile, 'prefix' => '', 'foreign_key_constraints' => true],
        });
        $app['config']->set('dk-backup.paths', ['storage/app/private']);
        $app['config']->set('cache.default', 'array');
        $app->afterResolving('migrator', fn ($migrator) => $migrator->path(__DIR__.'/Fixtures/database/migrations'));
    }

    protected function cleanFiles(): void
    {
        File::deleteDirectory(storage_path('dk-backups'));
        File::deleteDirectory(storage_path('framework/dk-backup'));
        File::deleteDirectory(storage_path('app/private'));
        File::delete(base_path('bootstrap/cache/dk-modules.php'));
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\Modules;

use Composer\Semver\Semver;
use Digitalku\Core\Digitalku;
use Digitalku\Core\Modules\Events\ModuleDisabled;
use Digitalku\Core\Modules\Events\ModuleEnabled;
use Digitalku\Core\Modules\Events\ModuleUninstalled;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps track of installed modules and their enabled state.
 *
 * State lives in the dk_modules table and is mirrored into a PHP cache file
 * (bootstrap/cache/dk-modules.php) so booting the app never queries the database.
 * A module that has no row yet (freshly installed) counts as enabled.
 * An uninstalled module keeps its row with installed_at = null (and enabled = false)
 * so it is not re-enabled on the next sync while its package is still present;
 * enabling it again installs it from scratch.
 */
class ModuleManager
{
    /** @var array<string, Module>|null */
    private ?array $modules = null;

    /** @var array<string, bool>|null */
    private ?array $states = null;

    public function __construct(
        private readonly Application $app,
        private readonly ModuleDiscovery $discovery,
        private readonly Filesystem $files,
        private readonly ConnectionResolverInterface $db,
        private readonly string $cachePath,
    ) {}

    public static function table(): string
    {
        return 'dk_modules';
    }

    /**
     * @return array<string, Module>
     */
    public function all(): array
    {
        $this->load();

        return $this->modules ?? [];
    }

    /**
     * @return array<string, Module>
     */
    public function enabled(): array
    {
        return array_filter($this->all(), fn (Module $module) => $this->isEnabled($module->name));
    }

    public function has(string $name): bool
    {
        return isset($this->all()[$name]);
    }

    public function find(string $name): Module
    {
        return $this->all()[$name] ?? throw ModuleException::notFound($name);
    }

    public function isEnabled(string $name): bool
    {
        $this->load();

        return $this->has($name) && ($this->states[$name] ?? true);
    }

    /**
     * Problems that prevent the module from being enabled (empty = OK).
     *
     * @return list<string>
     */
    public function unmetRequirements(Module $module): array
    {
        $problems = [];

        if ($module->requiredCore !== null && ! Semver::satisfies(Digitalku::version(), $module->requiredCore)) {
            $problems[] = sprintf('requires core %s, installed %s', $module->requiredCore, Digitalku::version());
        }

        foreach ($module->requiredModules as $name => $constraint) {
            if (! $this->has($name)) {
                $problems[] = "requires module {$name} {$constraint} which is not installed";
            } elseif (! Semver::satisfies($this->find($name)->version, $constraint)) {
                $problems[] = sprintf('requires module %s %s, installed %s', $name, $constraint, $this->find($name)->version);
            } elseif (! $this->isEnabled($name)) {
                $problems[] = "requires module {$name} to be enabled";
            }
        }

        return $problems;
    }

    /**
     * Enabled modules that require the given module.
     *
     * @return list<string>
     */
    public function dependents(string $name): array
    {
        $dependents = [];

        foreach ($this->enabled() as $module) {
            if (array_key_exists($name, $module->requiredModules)) {
                $dependents[] = $module->name;
            }
        }

        return $dependents;
    }

    /**
     * @throws ModuleException
     */
    public function enable(string $name, bool $migrate = true): void
    {
        $module = $this->find($name);
        $problems = $this->unmetRequirements($module);

        if ($problems !== []) {
            throw ModuleException::requirementsNotMet($name, $problems);
        }

        if ($migrate && $this->files->isDirectory($module->migrationsPath())) {
            Artisan::call('migrate', ['--path' => $module->migrationsPath(), '--realpath' => true, '--force' => true]);
        }

        $this->writeState($module, true);

        if ($module->provider !== null && class_exists($module->provider)) {
            $this->app->register($module->provider);
        }

        $this->app['events']->dispatch(new ModuleEnabled($module));
    }

    /**
     * @throws ModuleException
     */
    public function disable(string $name): void
    {
        $module = $this->find($name);
        $dependents = $this->dependents($name);

        if ($dependents !== []) {
            throw ModuleException::hasDependents($name, $dependents);
        }

        $this->writeState($module, false);

        $this->app['events']->dispatch(new ModuleDisabled($module));
    }

    /**
     * Installed modules (any state) that require the given module.
     *
     * @return list<string>
     */
    public function requiredBy(string $name): array
    {
        $installed = $this->installedNames();

        return array_values(array_map(fn (Module $m) => $m->name, array_filter(
            $this->all(),
            fn (Module $m) => array_key_exists($name, $m->requiredModules) && in_array($m->name, $installed, true),
        )));
    }

    public function isInstalled(string $name): bool
    {
        return $this->has($name) && in_array($name, $this->installedNames(), true);
    }

    /**
     * Roll back the module's migrations, remove its permissions and mark it as not installed.
     * Rows written by the module are lost; the package itself stays until removed with Composer.
     *
     * @throws ModuleException
     */
    public function uninstall(string $name): void
    {
        $module = $this->find($name);

        if (! $this->isInstalled($name)) {
            throw ModuleException::notInstalled($name);
        }

        $dependents = $this->requiredBy($name);
        if ($dependents !== []) {
            throw ModuleException::uninstallHasDependents($name, $dependents);
        }

        if ($this->files->isDirectory($module->migrationsPath())) {
            Artisan::call('migrate:reset', ['--path' => $module->migrationsPath(), '--realpath' => true, '--force' => true]);
        }

        $this->writeState($module, false);
        $this->query()->where('name', $module->name)->update(['installed_at' => null]);
        $this->rebuildCache();

        $this->app['events']->dispatch(new ModuleUninstalled($module));
    }

    /**
     * Installed time of each module that has a row (null = uninstalled).
     *
     * @return array<string, string|null>
     */
    public function installedAt(): array
    {
        if (! $this->tableExists()) {
            return [];
        }

        /** @var array<string, string|null> */
        return $this->query()->pluck('installed_at', 'name')->map(fn ($v) => $v === null ? null : (string) $v)->all();
    }

    /** @return list<string> */
    private function installedNames(): array
    {
        $rows = $this->installedAt();

        return array_values(array_filter(array_keys($this->all()), fn (string $n) => ! array_key_exists($n, $rows) || $rows[$n] !== null));
    }

    /**
     * Insert rows for newly discovered modules and refresh stored versions.
     * Returns modules whose stored version changed (need migrations).
     *
     * @return list<string>
     */
    public function sync(): array
    {
        if (! $this->tableExists()) {
            return [];
        }

        $this->load(fresh: true);
        $changed = [];
        $rows = $this->query()->get()->keyBy('name');

        foreach ($this->all() as $module) {
            $row = $rows->get($module->name);

            if ($row === null) {
                $this->query()->insert([
                    'name' => $module->name,
                    'version' => $module->version,
                    'enabled' => true,
                    'installed_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $changed[] = $module->name;
            } elseif ($row->version !== $module->version) {
                $this->query()->where('name', $module->name)->update(['version' => $module->version, 'updated_at' => now()]);
                $changed[] = $module->name;
            }
        }

        $this->rebuildCache();

        return $changed;
    }

    /**
     * Register service providers of enabled modules. Called by CoreServiceProvider.
     */
    public function registerProviders(): void
    {
        foreach ($this->enabled() as $module) {
            if ($module->provider !== null && class_exists($module->provider)) {
                $this->app->register($module->provider);
            }
        }
    }

    public function rebuildCache(): void
    {
        $this->modules = $this->discovery->discover();
        $this->states = $this->readStatesFromDatabase();

        $payload = [
            'modules' => array_map(fn (Module $m) => $m->toArray(), $this->modules),
            'states' => $this->states,
        ];

        $this->files->ensureDirectoryExists(dirname($this->cachePath));
        $this->files->put($this->cachePath, '<?php return '.var_export($payload, true).';'.PHP_EOL);
    }

    public function clearCache(): void
    {
        $this->files->delete($this->cachePath);
        $this->modules = null;
        $this->states = null;
    }

    public function cachePath(): string
    {
        return $this->cachePath;
    }

    private function load(bool $fresh = false): void
    {
        if ($this->modules !== null && ! $fresh) {
            return;
        }

        if (! $fresh && $this->files->isFile($this->cachePath)) {
            /** @var array{modules: array<string, array<string, mixed>>, states: array<string, bool>} $cached */
            $cached = require $this->cachePath;
            $this->modules = array_map(fn (array $data) => Module::fromArray($data), $cached['modules']);
            $this->states = $cached['states'];

            return;
        }

        $this->modules = $this->discovery->discover();
        $this->states = $this->readStatesFromDatabase();
    }

    /**
     * @return array<string, bool>
     */
    private function readStatesFromDatabase(): array
    {
        if (! $this->tableExists()) {
            return [];
        }

        return $this->query()->pluck('enabled', 'name')
            ->map(fn ($enabled) => (bool) $enabled)
            ->all();
    }

    private function writeState(Module $module, bool $enabled): void
    {
        if (! $this->tableExists()) {
            throw new ModuleException('Table '.self::table().' does not exist. Run migrations first.');
        }

        $this->query()->updateOrInsert(
            ['name' => $module->name],
            ['version' => $module->version, 'enabled' => $enabled, 'updated_at' => now()],
        );

        $this->query()->where('name', $module->name)->whereNull('installed_at')
            ->update(['installed_at' => now(), 'created_at' => now()]);

        $this->rebuildCache();
    }

    private function tableExists(): bool
    {
        try {
            return Schema::connection($this->db->getDefaultConnection())->hasTable(self::table());
        } catch (\Throwable) {
            return false; // no database configured yet (e.g. before installation)
        }
    }

    private function query(): Builder
    {
        return $this->db->connection()->table(self::table());
    }
}

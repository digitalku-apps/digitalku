<?php

declare(strict_types=1);

namespace Digitalku\Core\Console;

use Digitalku\Core\Digitalku;
use Digitalku\Core\System\About;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AboutCommand extends Command
{
    protected $signature = 'dk:about {--json : Machine-readable output (app, version, installed, demo, modules, theme)}';

    protected $description = 'Show Digitalku Core information';

    public function handle(): int
    {
        if ($this->option('json')) {
            $this->line((string) json_encode($this->report(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->components->twoColumnDetail('Digitalku Core', Digitalku::version());
        $this->components->twoColumnDetail('App', (string) config('dk.app'));
        $this->components->twoColumnDetail('Website', Digitalku::URL);

        return self::SUCCESS;
    }

    /**
     * Read-only snapshot for hosting panels. Never touches the network and never needs a login.
     *
     * @return array<string, mixed>
     */
    private function report(): array
    {
        $app = About::app();
        $installed = (bool) config('dk-installer.assume_installed') || is_file(storage_path('installed.lock'));

        return [
            'app' => $app['name'],
            'title' => $app['title'],
            'version' => $app['version'],
            'core' => Digitalku::version(),
            'installed' => $installed,
            'demo' => $installed && $this->demoRecords() > 0,
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'theme' => About::theme(),
            'modules' => array_map(
                fn (array $m) => ['name' => $m['name'], 'version' => $m['version'], 'enabled' => $m['enabled']],
                $installed ? About::modules() : [],
            ),
        ];
    }

    /** Rows in the installer's demo registry (0 when the table does not exist). */
    private function demoRecords(): int
    {
        try {
            return Schema::hasTable('dk_demo_records') ? DB::table('dk_demo_records')->count() : 0;
        } catch (Throwable) {
            return 0;
        }
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Theme;

use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Console\Command;

class PublishCommand extends Command
{
    protected $signature = 'dk:theme:publish {name? : Theme name (default: the active theme)}';

    protected $description = 'Copy theme assets to public/themes so the web server serves them directly';

    public function handle(ThemeManager $themes): int
    {
        $name = $this->argument('name') ?? $themes->activeName();
        $theme = is_string($name) ? $themes->find($name) : null;

        if ($theme === null) {
            $this->components->error('Theme not found.');

            return self::FAILURE;
        }

        if (! $themes->publish($theme)) {
            $this->components->warn("Nothing published for [{$theme->name}] (no assets/ folder or public/ not writable); assets are served through the app.");

            return self::SUCCESS;
        }

        $this->components->info("Assets of [{$theme->name}] published to {$themes->publicPath($theme)}.");

        return self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Theme;

use Digitalku\Core\Theme\Theme;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Console\Command;

class ListCommand extends Command
{
    protected $signature = 'dk:theme:list';

    protected $description = 'List frontend themes and whether they pass validation';

    public function handle(ThemeManager $themes): int
    {
        $active = $themes->activeName();
        $rows = [];

        foreach ($themes->all() as $key => $theme) {
            if (! $theme instanceof Theme) {
                $rows[] = [$key, '—', '—', '✗ '.$theme->getMessage()];

                continue;
            }
            $errors = $themes->errors($theme);
            $rows[] = [
                $theme->name.($theme->name === $active ? ' (active)' : ''),
                $theme->version,
                $theme->app ?? '*',
                $errors === [] ? '✓' : '✗ '.implode(' ', $errors),
            ];
        }

        $rows === [] ? $this->components->info('No themes found.') : $this->table(['Theme', 'Version', 'App', 'Valid'], $rows);

        return self::SUCCESS;
    }
}

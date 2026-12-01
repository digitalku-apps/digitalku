<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Lang;

use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Localization\TranslationCatalog;
use Illuminate\Console\Command;

class ImportCommand extends Command
{
    protected $signature = 'dk:lang:import {locale} {file}';

    protected $description = 'Import translated texts from JSON as changes (files stay untouched)';

    public function handle(TranslationCatalog $catalog): int
    {
        $locale = (string) $this->argument('locale');
        $file = (string) $this->argument('file');
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (! Locales::isKnown($locale) || ! is_array($data)) {
            $this->components->error(__('dk::localization.cli.invalid'));

            return self::FAILURE;
        }

        $this->components->info(__('dk::localization.cli.imported', ['count' => $catalog->import($locale, $data)]));

        return self::SUCCESS;
    }
}

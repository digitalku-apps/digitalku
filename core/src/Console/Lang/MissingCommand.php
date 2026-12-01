<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Lang;

use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Localization\TranslationCatalog;
use Illuminate\Console\Command;

class MissingCommand extends Command
{
    protected $signature = 'dk:lang:missing {locale} {--reference= : Compare with this locale (default: the default language, or "en")}';

    protected $description = 'List texts that are not translated yet (exit code 1 when some are missing)';

    public function handle(TranslationCatalog $catalog): int
    {
        $locale = (string) $this->argument('locale');
        $reference = (string) ($this->option('reference') ?: (Locales::default() !== $locale ? Locales::default() : ($locale === 'en' ? 'id' : 'en')));

        $missing = $catalog->missing($locale, $reference);

        if ($missing === []) {
            $this->components->info(__('dk::localization.cli.none_missing', ['locale' => $locale, 'reference' => $reference]));

            return self::SUCCESS;
        }

        foreach ($missing as $key) {
            $this->line($key);
        }
        $this->components->warn(__('dk::localization.cli.missing', ['count' => count($missing), 'locale' => $locale, 'reference' => $reference]));

        return self::FAILURE;
    }
}

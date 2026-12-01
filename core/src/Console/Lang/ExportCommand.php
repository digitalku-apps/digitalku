<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Lang;

use Digitalku\Core\Localization\TranslationCatalog;
use Illuminate\Console\Command;

class ExportCommand extends Command
{
    protected $signature = 'dk:lang:export {locale} {file}';

    protected $description = 'Export every text of a language (files + changes) to JSON';

    public function handle(TranslationCatalog $catalog): int
    {
        $texts = $catalog->effective((string) $this->argument('locale'));
        file_put_contents((string) $this->argument('file'), json_encode($texts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        $this->components->info(__('dk::localization.cli.exported', ['count' => count($texts)]));

        return self::SUCCESS;
    }
}

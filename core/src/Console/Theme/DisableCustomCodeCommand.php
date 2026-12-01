<?php

declare(strict_types=1);

namespace Digitalku\Core\Console\Theme;

use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Theme\CustomCode;
use Illuminate\Console\Command;

class DisableCustomCodeCommand extends Command
{
    protected $signature = 'dk:custom-code:disable';

    protected $description = 'Emergency switch: stop injecting the custom CSS/JS into the frontend (code is kept)';

    public function handle(): int
    {
        CustomCode::disable();
        Audit::record('custom_code.disabled', properties: ['via' => 'cli']);
        $this->components->info('Custom code disabled. Re-enable it in Settings → Appearance → Custom code.');

        return self::SUCCESS;
    }
}

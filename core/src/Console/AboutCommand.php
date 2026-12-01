<?php

declare(strict_types=1);

namespace Digitalku\Core\Console;

use Digitalku\Core\Digitalku;
use Illuminate\Console\Command;

class AboutCommand extends Command
{
    protected $signature = 'dk:about';

    protected $description = 'Show Digitalku Core information';

    public function handle(): int
    {
        $this->components->twoColumnDetail('Digitalku Core', Digitalku::version());
        $this->components->twoColumnDetail('App', (string) config('dk.app'));
        $this->components->twoColumnDetail('Website', Digitalku::URL);

        return self::SUCCESS;
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\Modules\Events;

use Digitalku\Core\Modules\Module;

final readonly class ModuleEnabled
{
    public function __construct(public Module $module) {}
}

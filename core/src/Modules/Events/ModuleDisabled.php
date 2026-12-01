<?php

declare(strict_types=1);

namespace Digitalku\Core\Modules\Events;

use Digitalku\Core\Modules\Module;

final readonly class ModuleDisabled
{
    public function __construct(public Module $module) {}
}

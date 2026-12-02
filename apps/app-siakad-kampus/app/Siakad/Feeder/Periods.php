<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Akademik\Models\Semester;
use Digitalku\Modules\Feeder\Contracts\FeederPeriods;

/** Feeder runs can be limited to one academic term (default: the active term). */
class Periods implements FeederPeriods
{
    public function label(): string
    {
        return __('siakad::siakad.semester.title');
    }

    public function options(): array
    {
        return Semester::options();
    }

    public function default(): ?string
    {
        $id = Semester::active()?->id;

        return $id === null ? null : (string) $id;
    }
}

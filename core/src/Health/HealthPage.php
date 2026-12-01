<?php

declare(strict_types=1);

namespace Digitalku\Core\Health;

use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Tools → Health: grouped results of the last run, with "run again". */
class HealthPage extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('core.health.view'), 403);
        if (app(HealthRegistry::class)->last() === null) {
            app(HealthRegistry::class)->run();
        }
    }

    public function runChecks(): void
    {
        abort_unless(auth()->user()?->can('core.health.view'), 403);
        app(HealthRegistry::class)->run();
        $this->dispatch('dk-toast', message: __('dk::health.done'), type: 'success');
    }

    public function render(): View
    {
        $registry = app(HealthRegistry::class);
        $results = $registry->last() ?? [];

        return view('dk::admin.health.page', [
            'registry' => $registry,
            'results' => $results,
            'overall' => HealthRegistry::overall($results),
            'counts' => HealthRegistry::counts($results),
            'lastRun' => $registry->lastRunAt(),
        ]);
    }
}

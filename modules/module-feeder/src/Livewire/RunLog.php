<?php

declare(strict_types=1);

namespace Digitalku\Modules\Feeder\Livewire;

use Digitalku\Modules\Feeder\Models\Log;
use Digitalku\Modules\Feeder\Models\Run;
use Digitalku\Modules\Feeder\Sync;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/** Progress and per-row log of one run (polls while running). */
class RunLog extends Component
{
    use WithPagination;

    #[Locked]
    public int $runId;

    public string $status = '';

    public function mount(int $runId): void
    {
        abort_unless(auth()->user()?->can('feeder.sync.view') ?? false, 403);
        $this->runId = $runId;
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $run = Run::query()->findOrFail($this->runId);

        return view('feeder::livewire.run-log', [
            'run' => $run,
            'labels' => array_map(fn ($entity) => $entity->label(), app(Sync::class)->entities()),
            'logs' => Log::query()->where('run_id', $run->id)->when($this->status !== '', fn ($q) => $q->where('status', $this->status))->orderBy('id')->paginate(50),
        ]);
    }
}

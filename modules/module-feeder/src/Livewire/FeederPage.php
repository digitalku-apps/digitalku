<?php

declare(strict_types=1);

namespace Digitalku\Modules\Feeder\Livewire;

use Digitalku\Modules\Feeder\FeederClient;
use Digitalku\Modules\Feeder\FeederException;
use Digitalku\Modules\Feeder\MappingException;
use Digitalku\Modules\Feeder\Models\MapRecord;
use Digitalku\Modules\Feeder\Models\Run;
use Digitalku\Modules\Feeder\Sync;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Connection test, entity choice, dry run, start a run; recent runs. */
class FeederPage extends Component
{
    /** @var list<string> */
    public array $selected = [];

    public bool $dryRun = true;

    public ?string $connection = null;

    public ?string $error = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('feeder.sync.view') ?? false, 403);
        $this->selected = array_keys(app(Sync::class)->entities());
    }

    public function testConnection(): void
    {
        abort_unless(auth()->user()?->can('feeder.sync.run') ?? false, 403);
        $this->error = null;
        try {
            $name = app(FeederClient::class)->test();
            $this->connection = __('feeder::feeder.connected', ['name' => $name !== '' ? $name : '—']);
        } catch (FeederException $e) {
            $this->connection = null;
            $this->error = $e->getMessage();
        }
    }

    public function start(): void
    {
        abort_unless(auth()->user()?->can('feeder.sync.run') ?? false, 403);
        $this->error = null;
        try {
            $run = app(Sync::class)->start(array_map('strval', $this->selected), $this->dryRun, auth()->user());
        } catch (FeederException|MappingException $e) {
            $this->error = $e->getMessage();

            return;
        }
        $this->dispatch('dk-toast', message: __('feeder::feeder.queued'), type: 'success');
        $this->redirectRoute('dk.feeder.admin.run', $run->id);
    }

    public function render(): View
    {
        $entities = app(Sync::class)->entities();
        $counts = MapRecord::query()->selectRaw('entity, status, count(*) as n')->groupBy('entity', 'status')->get()
            ->groupBy('entity')->map(fn ($rows) => $rows->pluck('n', 'status')->all());

        return view('feeder::livewire.page', [
            'entities' => $entities,
            'counts' => $counts,
            'configured' => app(FeederClient::class)->configured(),
            'canRun' => auth()->user()?->can('feeder.sync.run') ?? false,
            'runs' => Run::query()->latest('id')->limit(10)->get(),
        ]);
    }
}

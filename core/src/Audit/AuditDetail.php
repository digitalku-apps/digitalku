<?php

declare(strict_types=1);

namespace Digitalku\Core\Audit;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Drawer with one audit entry: who, when, where and the old → new diff. */
class AuditDetail extends Component
{
    #[Locked]
    public ?int $entryId = null;

    /** @param  array<string, mixed>  $params */
    public function open(array $params = []): void
    {
        Gate::authorize('core.audit.view');
        $id = $params['id'] ?? null;
        $this->entryId = is_numeric($id) ? (int) $id : null;
    }

    public function render(): View
    {
        $entry = $this->entryId !== null ? AuditEntry::query()->with(['causer', 'subject'])->find($this->entryId) : null;

        return view('dk::admin.audit.detail', ['entry' => $entry]);
    }
}

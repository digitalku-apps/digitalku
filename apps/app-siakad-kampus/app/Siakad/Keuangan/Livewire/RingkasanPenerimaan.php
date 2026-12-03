<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Livewire;

use App\Siakad\Keuangan\Penerimaan;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/** Totals of the receipts report, following the table filters. */
class RingkasanPenerimaan extends Component
{
    /** @var array<string, string> */
    public array $filters = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.tagihan.view') ?? false, 403);
        $this->filters = Penerimaan::filters(array_map('strval', (array) request()->query('f', [])));
    }

    /** @param  array<string, string>  $filters */
    #[On('siakad-penerimaan-filters')]
    public function apply(array $filters): void
    {
        $this->filters = Penerimaan::filters($filters);
    }

    public function render(): View
    {
        return view('siakad::livewire.ringkasan-penerimaan', ['r' => app(Penerimaan::class)->ringkasan($this->filters)]);
    }
}

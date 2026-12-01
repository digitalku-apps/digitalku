<?php

declare(strict_types=1);

namespace Digitalku\Core\Logs;

use Digitalku\Core\Audit\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Tools → System log (Super Admin): entries per file with level/date/text filters. */
class LogViewer extends Component
{
    use WithPagination;

    public const PER_PAGE = 50;

    #[Url(except: '')]
    public string $file = '';

    #[Url(except: '')]
    public string $level = '';

    #[Url(except: '')]
    public string $date = '';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('core.logs.view'), 403);
        $files = LogFiles::default()->files();
        if (LogFiles::default()->path($this->file) === null) {
            $this->file = $files[0]['name'] ?? '';
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['file', 'level', 'date', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function deleteFile(): void
    {
        abort_unless(auth()->user()?->can('core.logs.delete'), 403);
        if (LogFiles::default()->delete($this->file)) {
            Audit::record('logs.deleted', properties: ['file' => $this->file]);
            $this->dispatch('dk-toast', message: __('dk::logs.deleted', ['file' => $this->file]), type: 'success');
        }
        $this->file = LogFiles::default()->files()[0]['name'] ?? '';
        $this->resetPage();
    }

    public function render(): View
    {
        $logs = LogFiles::default();
        $parsed = $this->file !== '' ? $logs->entries($this->file) : ['entries' => [], 'truncated' => false];
        $term = mb_strtolower(trim($this->search));

        $entries = array_values(array_filter($parsed['entries'], fn (array $e) => ($this->level === '' || $e['level'] === $this->level)
            && ($this->date === '' || str_starts_with($e['time'], $this->date))
            && ($term === '' || str_contains(mb_strtolower($e['message'].' '.$e['details']), $term))));

        $page = $this->getPage();
        $paginator = new LengthAwarePaginator(array_slice($entries, ($page - 1) * self::PER_PAGE, self::PER_PAGE), count($entries), self::PER_PAGE, $page);

        return view('dk::admin.logs.viewer', [
            'files' => $logs->files(),
            'entries' => $paginator,
            'truncated' => $parsed['truncated'],
            'levels' => LogFiles::LEVELS,
        ]);
    }
}

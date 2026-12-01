<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Table;

use Closure;

/**
 * Optional table export (Excel/CSV/PDF). Core does not write those files
 * itself; a module (module-import-export) registers a handler here. Tables opt
 * in with DataTable::exportable(); the toolbar then shows an Export menu.
 *
 * The handler receives the ExportSource and the format and returns what the
 * Livewire action should return (a download response, or null after queueing).
 */
class TableExporter
{
    /** @var list<string> */
    private array $formats = [];

    /** @var (Closure(ExportSource, string): mixed)|null */
    private ?Closure $handler = null;

    /**
     * @param  list<string>  $formats  e.g. ['xlsx', 'csv', 'pdf']
     * @param  Closure(ExportSource, string): mixed  $handler
     */
    public function register(array $formats, Closure $handler): self
    {
        $this->formats = $formats;
        $this->handler = $handler;

        return $this;
    }

    public function forget(): self
    {
        $this->formats = [];
        $this->handler = null;

        return $this;
    }

    public function available(): bool
    {
        return $this->handler !== null && $this->formats !== [];
    }

    /** @return list<string> */
    public function formats(): array
    {
        return $this->formats;
    }

    public function export(ExportSource $source, string $format): mixed
    {
        abort_unless($this->handler !== null && in_array($format, $this->formats, true), 404);

        return ($this->handler)($source, $format);
    }
}

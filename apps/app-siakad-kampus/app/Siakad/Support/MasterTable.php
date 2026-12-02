<?php

declare(strict_types=1);

namespace App\Siakad\Support;

use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\DataTable;
use Illuminate\Database\Eloquent\Model;

/** Table of master records with edit (drawer) and delete actions. */
abstract class MasterTable extends DataTable
{
    /** Permission prefix, e.g. "siakad.prodi". */
    abstract protected function permission(): string;

    /** Drawer name of the edit form. */
    abstract protected function drawer(): string;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can($this->permission().'.view') ?? false, 403);
        parent::mount();
    }

    protected function exportable(): bool|string
    {
        return $this->permission().'.view';
    }

    protected function actions(): array
    {
        return [
            Action::drawer('edit', $this->drawer())->label(__('dk::ui.form.edit'))->icon('pencil')->can($this->permission().'.update'),
            Action::make('delete')->label(__('siakad::siakad.delete'))->icon('trash-2')->danger()
                ->confirm(__('siakad::siakad.delete_confirm'))->can($this->permission().'.delete')
                ->handle(fn (Model $record) => $this->deleteRecord($record)),
        ];
    }

    protected function deleteRecord(Model $record): void
    {
        $blocker = $record instanceof BlocksDeletion ? $record->deletionBlocker() : null;
        if ($blocker !== null) {
            $this->dispatch('dk-toast', message: $blocker, type: 'danger');

            return;
        }

        $record->delete();
        $this->dispatch('dk-toast', message: __('siakad::siakad.deleted'), type: 'success');
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\BulkAction;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/** "All notifications" page of the signed-in user. */
class NotificationsTable extends DataTable
{
    protected function query(): Builder
    {
        return NotificationBell::mine();
    }

    protected function tableKey(): string
    {
        return 'core.notifications';
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->latest();
    }

    protected function columns(): array
    {
        return [
            Column::make('data')->label(__('dk::notifications.columns.notification'))->notToggleable()
                ->html(fn (Model $n) => new HtmlString(view('dk::livewire.partials.notification-item', ['notification' => $n])->render())),
            Column::make('created_at')->label(__('dk::notifications.columns.time'))->dateTime()->sortable()->priority(2),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::toggle('unread')->label(__('dk::notifications.unread'))
                ->query(fn (Builder $q, string $v) => $v === '1' ? $q->whereNull('read_at') : $q->whereNotNull('read_at')),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('open')->label(__('dk::notifications.open'))->icon('arrow-right')
                ->visible(fn (Model $n) => filled(((array) $n->getAttribute('data'))['url'] ?? null))
                ->handle(function (Model $n) {
                    if ($n instanceof DatabaseNotification) {
                        $n->markAsRead();
                    }

                    return $this->redirect((string) ((array) $n->getAttribute('data'))['url']);
                }),
            Action::make('read')->label(__('dk::notifications.mark_read'))->icon('check')
                ->visible(fn (Model $n) => $n->getAttribute('read_at') === null)
                ->handle(fn (Model $n) => $n instanceof DatabaseNotification ? $n->markAsRead() : null),
            Action::make('delete')->label(__('dk::notifications.delete'))->icon('trash-2')->danger()
                ->handle(fn (Model $n) => $n->delete()),
        ];
    }

    protected function bulkActions(): array
    {
        return [
            BulkAction::make('read')->label(__('dk::notifications.mark_read'))->icon('check')
                ->handle(fn (Collection $items) => $items->each(fn ($n) => $n instanceof DatabaseNotification ? $n->markAsRead() : null)),
            BulkAction::make('delete')->label(__('dk::notifications.delete'))->icon('trash-2')->danger()->confirm(__('dk::notifications.delete_confirm'))
                ->handle(fn (Collection $items) => $items->each->delete()),
        ];
    }

    protected function emptyMessage(): string
    {
        return __('dk::notifications.empty');
    }
}

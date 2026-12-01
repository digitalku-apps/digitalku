<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/** Email delivery log (last 30 days) with a "send test email" form. */
class MailLogTable extends DataTable
{
    public string $testEmail = '';

    protected function query(): Builder
    {
        Gate::authorize('core.settings.email');

        return MailLogEntry::query();
    }

    protected function tableKey(): string
    {
        return 'core.mail-log';
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('dk::notifications.mail_log.'.$k);

        return [
            Column::make('created_at')->label($t('time'))->dateTime()->sortable(),
            Column::make('to')->label($t('to'))->searchable(),
            Column::make('subject')->label($t('subject'))->searchable()->priority(2),
            Column::make('status')->label($t('status'))->badge([$t('sent') => 'success', $t('failed') => 'danger'])
                ->format(fn ($v) => [in_array($v, ['sent', 'failed'], true) ? $t((string) $v) : (string) $v]),
            Column::make('error')->label($t('error'))->priority(3)
                ->format(fn ($v, Model $e) => $v !== null ? mb_strimwidth((string) $v, 0, 120, '…') : null),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::select('status')->label(__('dk::notifications.mail_log.status'))
                ->options(['sent' => __('dk::notifications.mail_log.sent'), 'failed' => __('dk::notifications.mail_log.failed')]),
        ];
    }

    protected function toolbarView(): ?string
    {
        return 'dk::admin.mail-log.toolbar';
    }

    public function sendTest(): void
    {
        Gate::authorize('core.settings.email');
        $this->validate(['testEmail' => ['required', 'email']], [], ['testEmail' => __('dk::notifications.mail_log.to')]);

        $error = MailTester::send($this->testEmail);
        $error === null
            ? $this->dispatch('dk-toast', message: __('dk::notifications.test_mail.sent', ['email' => $this->testEmail]), type: 'success')
            : $this->dispatch('dk-toast', message: __('dk::notifications.test_mail.failed', ['error' => $error]), type: 'danger');
        $this->dispatch('dk-drawer-close', name: 'mail-test');
    }

    protected function emptyMessage(): string
    {
        return __('dk::notifications.mail_log.empty');
    }
}

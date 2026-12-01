<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup;

use Digitalku\Core\Auth\PasswordConfirmation;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;

/** Backup history (Tools → Backup). */
class BackupsTable extends DataTable
{
    protected function query(): Builder
    {
        Gate::authorize('backup.backups.view');

        return BackupRecord::query()->with('creator');
    }

    protected function tableKey(): string
    {
        return 'backup.history';
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('backup::backup.'.$k);
        $labels = fn (string $group) => collect(match ($group) {
            'types' => BackupRecord::TYPES, 'statuses' => BackupRecord::STATUSES, default => BackupRecord::TRIGGERS,
        })->mapWithKeys(fn ($v) => [$v => $t("{$group}.{$v}")])->all();

        return [
            Column::make('created_at')->label($t('columns.time'))->dateTime()->sortable(),
            Column::make('type')->label($t('columns.type'))->format(fn ($v) => $labels('types')[$v] ?? $v),
            Column::make('status')->label($t('columns.status'))
                ->badge([$t('statuses.success') => 'success', $t('statuses.failed') => 'danger', $t('statuses.running') => 'warning'])
                ->format(fn ($v) => [$labels('statuses')[$v] ?? (string) $v]),
            Column::make('trigger')->label($t('columns.trigger'))->priority(2)->format(fn ($v) => $labels('triggers')[$v] ?? $v),
            Column::make('disks')->label($t('columns.disks'))->priority(2)
                ->format(fn ($v, Model $r) => collect((array) $r->getAttribute('disks'))->map(fn ($d) => Disks::options()[$d] ?? $d)->implode(', ')),
            Column::make('size')->label($t('columns.size'))->priority(2)->format(fn ($v) => $v !== null ? Number::fileSize((int) $v, 1) : '—'),
            Column::make('note')->label($t('columns.note'))->priority(3)
                ->format(fn ($v, Model $r) => $r->getAttribute('status') === 'failed' ? mb_strimwidth((string) $r->getAttribute('error'), 0, 120, '…') : $v),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('backup::backup.'.$k);

        return [
            Filter::select('status')->label($t('columns.status'))->options(collect(BackupRecord::STATUSES)->mapWithKeys(fn ($s) => [$s => $t('statuses.'.$s)])->all()),
            Filter::select('type')->label($t('columns.type'))->options(collect(BackupRecord::TYPES)->mapWithKeys(fn ($s) => [$s => $t('types.'.$s)])->all()),
            Filter::select('disk')->label($t('columns.disks'))->options(Disks::options())
                ->query(fn (Builder $q, $value) => $q->where('disks', 'like', '%"'.str_replace(['%', '_'], ['\%', '\_'], (string) $value).'"%')),
        ];
    }

    protected function actions(): array
    {
        $t = fn (string $k) => __('backup::backup.actions.'.$k);
        $ok = fn (Model $r) => $r->getAttribute('status') === 'success';

        return [
            Action::make('download')->label($t('download'))->icon('download')->can('backup.backups.download')->visible($ok)
                ->url(fn (Model $r) => route('dk.backup.admin.download', $r->getKey())),
            Action::drawer('restore', 'backup-restore')->label($t('restore'))->icon('history')->can('backup.backups.restore')->visible($ok),
            Action::make('delete')->label($t('delete'))->icon('trash-2')->danger()->confirm($t('delete_confirm'))->can('backup.backups.delete')
                ->visible(fn (Model $r) => $r->getAttribute('status') !== 'running')
                ->handle(function (Model $record) {
                    if (! PasswordConfirmation::isRecent()) {
                        return $this->redirect(PasswordConfirmation::redirectUrl(route('dk.backup.admin.index')));
                    }
                    /** @var BackupRecord $record */
                    app(BackupManager::class)->delete($record);
                    $this->dispatch('dk-toast', message: __('backup::backup.messages.deleted'), type: 'success');

                    return null;
                }),
        ];
    }

    protected function toolbarView(): ?string
    {
        return 'backup::toolbar';
    }

    protected function emptyMessage(): string
    {
        return __('backup::backup.empty');
    }
}

<?php

declare(strict_types=1);

namespace Digitalku\Core\Audit;

use Digitalku\Core\Auth\Users;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Read-only audit log: no edit or delete (spec 09 §2). */
class AuditTable extends DataTable
{
    protected function query(): Builder
    {
        return AuditEntry::query();
    }

    protected function tableKey(): string
    {
        return 'core.audit';
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('dk::audit.columns.'.$k);

        return [
            Column::make('created_at')->label($t('time'))->dateTime()->sortable()->notToggleable(),
            Column::make('causer.name')->label($t('user'))
                ->format(fn ($name, Model $e) => $name ?? ($e->getAttribute('causer_id') !== null ? '#'.$e->getAttribute('causer_id') : __('dk::audit.system'))),
            Column::make('log_name')->label($t('module'))->badge()->priority(2),
            Column::make('description')->label($t('event'))->searchable()
                ->format(fn ($v, Model $e) => $e instanceof AuditEntry ? $e->eventLabel() : (string) $v),
            Column::make('subject_type')->label($t('subject'))->priority(2)
                ->format(fn ($v, Model $e) => $e instanceof AuditEntry ? $e->subjectLabel() : null),
            Column::make('ip')->label($t('ip'))->searchable()->priority(3),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('dk::audit.columns.'.$k);

        return [
            Filter::select('log_name')->label($t('module'))
                ->options(fn () => AuditEntry::query()->distinct()->orderBy('log_name')->pluck('log_name', 'log_name')->filter()->all()),
            Filter::select('event')->label($t('event'))
                ->options(fn () => AuditEntry::query()->distinct()->orderBy('event')->pluck('event')->filter()
                    ->mapWithKeys(fn ($e) => [$e => (new AuditEntry(['event' => $e]))->eventLabel()])->all()),
            Filter::select('causer_id')->label($t('user'))->advanced()
                ->options(fn () => Users::model()::query()
                    ->whereIn('id', AuditEntry::query()->whereNotNull('causer_id')->distinct()->select('causer_id'))
                    ->orderBy('name')->limit(500)->pluck('name', 'id')->all()),
            Filter::date('from')->label($t('from'))->advanced()
                ->query(fn (Builder $q, string $v) => $q->whereDate('created_at', '>=', $v)),
            Filter::date('until')->label($t('until'))->advanced()
                ->query(fn (Builder $q, string $v) => $q->whereDate('created_at', '<=', $v)),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::drawer('view', 'audit-detail')->label(__('dk::audit.detail'))->icon('eye'),
        ];
    }

    protected function toolbarView(): ?string
    {
        return 'dk::admin.audit.toolbar';
    }

    protected function emptyMessage(): string
    {
        return __('dk::audit.empty');
    }

    /** CSV of the rows matching the current search and filters. */
    public function export(): StreamedResponse
    {
        Gate::authorize('core.audit.export');

        $query = $this->filteredQuery()->with('causer');
        $t = fn (string $k) => __('dk::audit.columns.'.$k);

        Audit::record('audit.exported', properties: ['filters' => $this->filters, 'search' => $this->search]);

        return response()->streamDownload(function () use ($query, $t) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for spreadsheet apps
            fputcsv($out, [$t('time'), $t('user'), $t('module'), $t('event'), $t('subject'), $t('ip'), $t('user_agent'), $t('changes'), $t('properties')], escape: '');

            foreach ($query->cursor() as $entry) {
                /** @var AuditEntry $entry */
                fputcsv($out, [
                    $entry->created_at?->toIso8601String(),
                    $entry->causer?->getAttribute('name'),
                    $entry->log_name,
                    $entry->eventLabel(),
                    $entry->subjectLabel(),
                    $entry->ip,
                    $entry->user_agent,
                    $entry->attribute_changes?->isNotEmpty() ? json_encode($entry->attribute_changes, JSON_UNESCAPED_UNICODE) : '',
                    $entry->properties?->isNotEmpty() ? json_encode($entry->properties, JSON_UNESCAPED_UNICODE) : '',
                ], escape: '');
            }
            fclose($out);
        }, 'audit-log-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

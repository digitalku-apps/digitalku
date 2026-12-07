<?php

declare(strict_types=1);

namespace App\News\Iklan\Livewire;

use App\Models\User;
use App\News\Iklan\Models\Ad;
use App\News\Support\MasterTable;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Ads with their all-time impressions, clicks and CTR (spec 40 §8). */
class IklanTable extends MasterTable
{
    protected function permission(): string
    {
        return 'news.iklan';
    }

    protected function drawer(): string
    {
        return 'news-iklan-form';
    }

    protected function query(): Builder
    {
        return Ad::query()
            ->withSum('stats as total_tayang', 'tayang')
            ->withSum('stats as total_klik', 'klik');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('slot')->orderByDesc('prioritas')->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('news::news.iklan.'.$k);

        return [
            Column::make('nama')->label($t('nama'))->searchable(),
            Column::make('slot')->label($t('slot'))->format(fn ($v) => $t('slot_'.$v)),
            Column::make('tipe')->label($t('tipe'))->format(fn ($v) => $t('tipe_'.$v))->priority(3),
            Column::make('aktif')->label($t('status_kolom'))
                ->badge([$t('status.aktif') => 'success', $t('status.terjadwal') => 'info', $t('status.berakhir') => 'gray', $t('status.nonaktif') => 'warning'])
                ->format(fn ($v, Model $a) => $a instanceof Ad ? [$t('status.'.$a->statusTampil())] : []),
            Column::make('prioritas')->label($t('prioritas'))->alignEnd()->sortable()->priority(3),
            Column::make('total_tayang')->label($t('tayang'))->alignEnd()->format(fn ($v) => number_format((int) $v, 0, ',', '.'))->priority(2),
            Column::make('total_klik')->label($t('klik'))->alignEnd()->format(fn ($v) => number_format((int) $v, 0, ',', '.'))->priority(2),
            Column::make('ctr')->label($t('ctr'))->alignEnd()->priority(3)
                ->format(fn ($v, Model $a) => (int) $a->getAttribute('total_tayang') > 0
                    ? number_format((int) $a->getAttribute('total_klik') / (int) $a->getAttribute('total_tayang') * 100, 2, ',', '.').'%' : '—'),
            Column::make('selesai_at')->label($t('selesai'))->dateTime()->sortable()->priority(3),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('news::news.iklan.'.$k);

        return [
            Filter::select('slot')->label($t('slot'))->options(collect(Ad::SLOT)->mapWithKeys(fn ($s) => [$s => $t('slot_'.$s)])->all()),
            Filter::toggle('aktif')->label(__('news::news.aktif')),
        ];
    }

    protected function actions(): array
    {
        $u = auth()->user();
        // Code ads may hold scripts: only a super-admin may open or delete them.
        $boleh = fn (Model $a) => ! ($a instanceof Ad && $a->tipe === Ad::KODE) || ($u instanceof User && $u->isSuperAdmin());

        return array_map(fn (Action $a) => $a->visible($boleh), parent::actions());
    }

    protected function deleteRecord(Model $record): void
    {
        $u = auth()->user();
        abort_if($record instanceof Ad && $record->tipe === Ad::KODE && ! ($u instanceof User && $u->isSuperAdmin()), 403);
        parent::deleteRecord($record);
    }
}

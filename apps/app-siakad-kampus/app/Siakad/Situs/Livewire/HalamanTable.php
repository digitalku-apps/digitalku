<?php

declare(strict_types=1);

namespace App\Siakad\Situs\Livewire;

use App\Siakad\Situs\Models\Halaman;
use App\Siakad\Situs\Publik;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Column;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class HalamanTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.halaman';
    }

    protected function drawer(): string
    {
        return 'siakad-halaman-form';
    }

    protected function query(): Builder
    {
        return Halaman::query();
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.halaman.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable()
                ->format(fn ($v, Model $r) => $r instanceof Halaman ? $r->getTranslation('judul', app()->getLocale()) : ''),
            Column::make('slug')->label($t('alamat'))->searchable()
                ->html(fn (Model $r) => new HtmlString('<a href="'.e(Publik::url('situs.halaman', ['halaman' => $r->getAttribute('slug')])).'" target="_blank" rel="noopener" class="font-mono text-xs text-primary-600 hover:underline">/halaman/'.e((string) $r->getAttribute('slug')).'</a>'))
                ->priority(2),
            Column::make('urutan')->label($t('urutan'))->sortable()->alignEnd()->priority(3),
            Column::make('tampil_di_menu')->label($t('tampil_di_menu'))->boolean()->priority(3),
            Column::make('terbit')->label($t('terbit'))->boolean(),
        ];
    }
}

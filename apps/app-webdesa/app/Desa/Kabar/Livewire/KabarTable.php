<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Livewire;

use App\Desa\Kabar\Akses;
use App\Desa\Kabar\Models\Kabar;
use App\Desa\Kabar\Models\Kategori;
use App\Desa\Support\MasterTable;
use App\Models\User;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** News list; writers only see their own items (spec 50 §3). */
class KabarTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.kabar';
    }

    protected function drawer(): string
    {
        return 'desa-kabar-form';
    }

    protected function query(): Builder
    {
        return Akses::batasi(Kabar::query()->with(['kategori', 'penulis']), $this->user());
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByRaw('diterbitkan_at is null desc')->orderByDesc('diterbitkan_at')->orderByDesc('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.kabar.'.$k);

        return [
            Column::make('judul')->label($t('judul'))->searchable(),
            Column::make('kategori.nama')->label($t('kategori'))->priority(2),
            Column::make('status')->label($t('status'))->badge(['draf' => 'gray', 'terbit' => 'success', 'terjadwal' => 'info'])
                ->format(fn ($v, Model $k) => [$k instanceof Kabar ? $k->statusTampil() : (string) $v]),
            Column::make('diterbitkan_at')->label($t('diterbitkan_at'))->dateTime()->sortable()->priority(2),
            Column::make('penulis.name')->label($t('penulis'))->priority(3),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('desa::desa.kabar.'.$k);

        return [
            Filter::select('status')->label($t('status'))->options(['draf' => $t('status_draf'), 'terbit' => $t('status_terbit')]),
            Filter::select('kategori_id')->label($t('kategori'))->options(fn () => Kategori::options()),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::drawer('edit', $this->drawer())->label(__('dk::ui.form.edit'))->icon('pencil')->can('desa.kabar.update')
                ->visible(fn (Model $k) => $k instanceof Kabar && Akses::bolehUbah($this->user(), $k)),
            Action::make('delete')->label(__('desa::desa.delete'))->icon('trash-2')->danger()->confirm(__('desa::desa.delete_confirm'))->can('desa.kabar.delete')
                ->visible(fn (Model $k) => $k instanceof Kabar && Akses::bolehHapus($this->user(), $k))
                ->handle(function (Model $k) {
                    abort_unless($k instanceof Kabar && Akses::bolehHapus($this->user(), $k), 403);
                    $this->deleteRecord($k);
                }),
        ];
    }

    private function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}

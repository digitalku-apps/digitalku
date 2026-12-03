<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Orang\Akun;
use App\Siakad\Orang\DaftarAkun;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\BulkAction;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class DosenTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.dosen';
    }

    protected function drawer(): string
    {
        return 'siakad-dosen-form';
    }

    protected function query(): Builder
    {
        return Dosen::query()->with('prodi')->withCount('perwalian');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('nama');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.dosen.'.$k);
        $status = fn (string $s) => $t('status_list.'.$s);

        return [
            Column::make('nama')->label($t('nama'))->searchable()->sortable()
                ->format(fn ($v, Model $r) => $r instanceof Dosen ? $r->namaLengkap() : ''),
            Column::make('nidn')->label('NIDN')->searchable(),
            Column::make('nip')->label('NIP')->searchable()->priority(3)->hidden(),
            Column::make('prodi_id')->label($t('homebase'))->priority(2)
                ->format(fn ($v, Model $r) => $r instanceof Dosen ? (string) $r->prodi?->label() : ''),
            Column::make('jabatan_fungsional')->label($t('jabatan'))->priority(3),
            Column::make('perwalian_count')->label($t('perwalian'))->alignEnd()->priority(3)->notExportable(),
            Column::make('status')->label(__('siakad::siakad.status'))
                ->badge([$status('aktif') => 'success', $status('keluar') => 'danger', $status('pensiun') => 'gray', $status('cuti') => 'warning', $status('tugas_belajar') => 'info'])
                ->format(fn ($v) => [$status((string) $v)]),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('siakad::siakad.dosen.'.$k);

        return [
            Filter::select('prodi_id')->label($t('homebase'))->options(fn () => Prodi::options()),
            Filter::select('status')->label(__('siakad::siakad.status'))->options(collect(Dosen::STATUS)->mapWithKeys(fn ($s) => [$s => $t('status_list.'.$s)])->all()),
        ];
    }

    protected function bulkActions(): array
    {
        return [
            BulkAction::make('credentials')->label(__('siakad::siakad.akun.bulk'))->icon('key-round')
                ->confirm(__('siakad::siakad.akun.bulk_confirm'))->can('siakad.dosen.update')
                ->handle(fn (Collection $records) => app(DaftarAkun::class)->unduh($records->load('user'), 'dosen')),
        ];
    }

    protected function actions(): array
    {
        return [
            ...parent::actions(),
            Action::make('reset_password')->label(__('siakad::siakad.akun.reset'))->icon('key-round')
                ->confirm(__('siakad::siakad.akun.reset_confirm'))->can('siakad.dosen.update')
                ->visible(fn (Model $r) => $r instanceof Dosen && $r->user !== null)
                ->handle(function (Model $r) {
                    if ($r instanceof Dosen && $r->user !== null) {
                        $this->dispatch('siakad-credentials', name: $r->namaLengkap(), username: (string) $r->user->getAttribute('username'), password: app(Akun::class)->resetPassword($r->user));
                    }
                }),
        ];
    }

    protected function deleteRecord(Model $record): void
    {
        $user = $record instanceof Dosen ? $record->user : null;
        $blocked = $record instanceof Dosen && $record->deletionBlocker() !== null;
        parent::deleteRecord($record);
        if (! $blocked) {
            app(Akun::class)->release($user, 'dosen');
        }
    }
}

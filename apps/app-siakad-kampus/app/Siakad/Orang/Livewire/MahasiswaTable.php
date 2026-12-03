<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Orang\Akun;
use App\Siakad\Orang\DaftarAkun;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Support\MasterTable;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\BulkAction;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class MahasiswaTable extends MasterTable
{
    protected function permission(): string
    {
        return 'siakad.mahasiswa';
    }

    protected function drawer(): string
    {
        return 'siakad-mahasiswa-form';
    }

    protected function query(): Builder
    {
        return Mahasiswa::query()->with(['prodi', 'dosenWali']);
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderByDesc('angkatan')->orderBy('nim');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.mahasiswa.'.$k);
        $status = fn (string $s) => $t('status_list.'.$s);

        return [
            Column::make('nim')->label('NIM')->searchable()->sortable(),
            Column::make('nama')->label($t('nama'))->searchable()->sortable(),
            Column::make('prodi_id')->label(__('siakad::siakad.prodi.title'))->priority(2)
                ->format(fn ($v, Model $r) => $r instanceof Mahasiswa ? (string) $r->prodi?->label() : ''),
            Column::make('angkatan')->label($t('angkatan'))->sortable()->priority(2),
            Column::make('dosen_wali_id')->label($t('dosen_wali'))->priority(3)
                ->format(fn ($v, Model $r) => $r instanceof Mahasiswa ? (string) $r->dosenWali?->namaLengkap() : ''),
            Column::make('kelas_program')->label($t('kelas_program'))->priority(3)->hidden()->format(fn ($v) => $t('kelas_list.'.$v)),
            Column::make('email')->label('Email')->priority(3)->hidden(),
            Column::make('status')->label(__('siakad::siakad.status'))
                ->badge([$status('aktif') => 'success', $status('cuti') => 'warning', $status('non_aktif') => 'gray', $status('lulus') => 'primary',
                    $status('mengundurkan_diri') => 'danger', $status('dikeluarkan') => 'danger', $status('wafat') => 'gray'])
                ->format(fn ($v) => [$status((string) $v)]),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('siakad::siakad.mahasiswa.'.$k);

        return [
            Filter::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->options(fn () => Prodi::options()),
            Filter::select('angkatan')->label($t('angkatan'))
                ->options(fn () => Mahasiswa::query()->distinct()->orderByDesc('angkatan')->pluck('angkatan', 'angkatan')->map(fn ($a) => (string) $a)->all()),
            Filter::select('status')->label(__('siakad::siakad.status'))->options(collect(Mahasiswa::STATUS)->mapWithKeys(fn ($s) => [$s => $t('status_list.'.$s)])->all()),
        ];
    }

    protected function bulkActions(): array
    {
        return [
            BulkAction::make('credentials')->label(__('siakad::siakad.akun.bulk'))->icon('key-round')
                ->confirm(__('siakad::siakad.akun.bulk_confirm'))->can('siakad.mahasiswa.update')
                ->handle(fn (Collection $records) => app(DaftarAkun::class)->unduh($records->load('user'), 'mahasiswa')),
        ];
    }

    protected function actions(): array
    {
        return [
            ...parent::actions(),
            Action::make('transkrip')->label(__('siakad::siakad.nilai.transkrip'))->icon('scroll-text')
                ->can(fn () => (auth()->user()?->can('siakad.nilai.view') ?? false) || (auth()->user()?->can('siakad.nilai.update') ?? false))
                ->url(fn (Model $r) => route('dk.siakad.admin.nilai.mahasiswa.transkrip', $r->getKey())),
            Action::drawer('keuangan', 'siakad-mahasiswa-keuangan')->label(__('siakad::siakad.keuangan.student_finance'))->icon('wallet')->can('siakad.tagihan.update'),
            Action::drawer('status', 'siakad-mahasiswa-status')->label(__('siakad::siakad.mahasiswa.change_status'))->icon('repeat')->can('siakad.mahasiswa.update'),
            Action::make('reset_password')->label(__('siakad::siakad.akun.reset'))->icon('key-round')
                ->confirm(__('siakad::siakad.akun.reset_confirm'))->can('siakad.mahasiswa.update')
                ->visible(fn (Model $r) => $r instanceof Mahasiswa && $r->user !== null)
                ->handle(function (Model $r) {
                    if ($r instanceof Mahasiswa && $r->user !== null) {
                        $this->dispatch('siakad-credentials', name: $r->nama, username: (string) $r->user->getAttribute('username'), password: app(Akun::class)->resetPassword($r->user));
                    }
                }),
        ];
    }

    protected function deleteRecord(Model $record): void
    {
        $user = $record instanceof Mahasiswa ? $record->user : null;
        $blocked = $record instanceof Mahasiswa && $record->deletionBlocker() !== null;
        parent::deleteRecord($record);
        if (! $blocked) {
            app(Akun::class)->release($user, 'mahasiswa');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Keuangan\Kasir;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Keuangan\Models\Tarif;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Bills within the user's program scope (finance staff; BAAK / kaprodi read-only). */
class TagihanTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('siakad.tagihan.view') ?? false, 403);
        parent::mount();
    }

    protected function query(): Builder
    {
        return Tagihan::query()->with(['mahasiswa', 'semester'])->latest('id');
    }

    protected function exportable(): bool|string
    {
        return 'siakad.tagihan.export';
    }

    /** @return array<string, string> */
    public static function statusBadges(): array
    {
        $s = fn (string $k) => __('siakad::siakad.keuangan.status_list.'.$k);

        return [$s('belum') => 'danger', $s('sebagian') => 'warning', $s('lunas') => 'success', $s('batal') => 'gray'];
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);
        $tg = fn (Model $r) => $r instanceof Tagihan ? $r : null;

        return [
            Column::make('nomor')->label($t('number'))->searchable(),
            Column::make('mahasiswa.nim')->label('NIM')->searchable(),
            Column::make('mahasiswa.nama')->label(__('siakad::siakad.mahasiswa.nama'))->searchable(),
            Column::make('jenis')->label($t('jenis'))->priority(2)->format(fn ($v) => $t('jenis_'.$v)),
            Column::make('semester_id')->label(__('siakad::siakad.semester.title'))->priority(3)->format(fn ($v, Model $r) => (string) $tg($r)?->semester?->name()),
            Column::make('total')->label($t('total'))->alignEnd()->sortable()->format(fn ($v) => Kasir::rupiah($v)),
            Column::make('dibayar')->label($t('paid_total'))->alignEnd()->priority(2)->format(fn ($v) => Kasir::rupiah($v)),
            Column::make('status')->label(__('siakad::siakad.status'))->badge(self::statusBadges())
                ->format(fn ($v) => [$t('status_list.'.$v)]),
            Column::make('jatuh_tempo')->label($t('due'))->date()->priority(3),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);

        return [
            Filter::select('semester_id')->label(__('siakad::siakad.semester.title'))->options(fn () => Semester::options()),
            Filter::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->options(fn () => Prodi::options()),
            Filter::select('jenis')->label($t('jenis'))->options(collect(Tarif::JENIS)->mapWithKeys(fn ($j) => [$j => $t('jenis_'.$j)])->all()),
            Filter::select('status')->label(__('siakad::siakad.status'))->options(collect(Tagihan::STATUS)->mapWithKeys(fn ($s) => [$s => $t('status_list.'.$s)])->all()),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('detail')->label(__('siakad::siakad.keuangan.open'))->icon('eye')
                ->url(fn (Model $r) => route('dk.siakad.admin.keuangan.tagihan.show', $r->getKey())),
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Desa\Penduduk\Livewire;

use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Profil\Models\Wilayah;
use App\Desa\Situs\Situs;
use App\Desa\Support\MasterTable;
use Digitalku\Core\Audit\Audit;
use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Residents: NIK masked in the list, exact NIK search through the hash, export only with
 * desa.penduduk.export (audited) — spec 50 §9.
 */
class PendudukTable extends MasterTable
{
    protected function permission(): string
    {
        return 'desa.penduduk';
    }

    protected function drawer(): string
    {
        return 'desa-penduduk-form';
    }

    protected function query(): Builder
    {
        return Penduduk::query()->with('wilayah.parent.parent');
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('nama');
    }

    protected function exportable(): bool|string
    {
        return 'desa.penduduk.export';
    }

    public function runExport(string $format): mixed
    {
        abort_unless($this->canExport(), 403);
        Audit::record('desa.penduduk.export', Audit::logNameFor(static::class), null, ['format' => $format, 'filters' => $this->filters, 'search' => $this->search !== '' ? '[…]' : null], [], auth()->user());

        return parent::runExport($format);
    }

    /** A 16-digit term is an exact NIK lookup (via the hash); anything else searches names. */
    protected function applySearch(Builder $query): void
    {
        $digits = Penduduk::digit($this->search);
        if (strlen($digits) === 16 && strlen(trim($this->search)) <= 20) {
            $query->where('nik_hash', Penduduk::hash($digits));

            return;
        }
        parent::applySearch($query);
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('desa::desa.penduduk.'.$k);
        $p = fn (Model $r): ?Penduduk => $r instanceof Penduduk ? $r : null;

        return [
            Column::make('nik')->label($t('nik'))->format(fn ($v, Model $r) => $p($r)?->nikSamar() ?? '')->exportUsing(fn ($v) => (string) $v),
            Column::make('nama')->label($t('nama'))->searchable()->sortable(),
            Column::make('jenis_kelamin')->label($t('jenis_kelamin'))->format(fn ($v) => Penduduk::label('jenis_kelamin', $v))->priority(2),
            Column::make('tanggal_lahir')->label($t('umur'))->sortable()->priority(2)
                ->format(fn ($v, Model $r) => ($x = $p($r)) !== null ? __('desa::desa.penduduk.tahun_umur', ['n' => $x->umur()]) : '')
                ->exportUsing(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v),
            Column::make('wilayah_id')->label($t('wilayah'))->priority(3)->format(fn ($v, Model $r) => $p($r)?->wilayah?->path() ?? '–'),
            Column::make('status')->label($t('status'))
                ->badge([Penduduk::label('status', 'hidup') => 'success', Penduduk::label('status', 'meninggal') => 'gray', Penduduk::label('status', 'pindah') => 'warning'])
                ->format(fn ($v) => [Penduduk::label('status', $v)]),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::make('detail')->label(__('desa::desa.penduduk.detail'))->icon('eye')->url(fn (Model $r) => route('dk.desa.admin.penduduk.show', $r->getKey())),
            ...parent::actions(),
        ];
    }

    protected function filters(): array
    {
        $t = fn (string $k) => __('desa::desa.penduduk.'.$k);

        return [
            Filter::select('status')->label($t('status'))->options(Penduduk::opsi('status')),
            Filter::select('jenis_kelamin')->label($t('jenis_kelamin'))->options(Penduduk::opsi('jenis_kelamin')),
            Filter::select('dusun')->label($t('dusun'))->options(fn () => Wilayah::options(Wilayah::DUSUN))
                ->query(fn (Builder $q, string $v) => $q->whereIn('wilayah_id', Wilayah::keturunan((int) $v))),
            Filter::select('rt')->label($t('rt'))->options(fn () => Wilayah::options(Wilayah::RT))->advanced()
                ->query(fn (Builder $q, string $v) => $q->where('wilayah_id', (int) $v)),
            Filter::select('umur')->label($t('umur'))->options(collect(self::UMUR)->mapWithKeys(fn ($r, $k) => [$k => $t('umur_'.$k)])->all())
                ->query(function (Builder $q, string $v) {
                    [$min, $max] = self::UMUR[$v] ?? [0, null];
                    $hari = now(Situs::zona())->startOfDay();
                    $q->where('tanggal_lahir', '<=', $hari->copy()->subYears($min)->toDateString());
                    if ($max !== null) {
                        $q->where('tanggal_lahir', '>', $hari->copy()->subYears($max + 1)->toDateString());
                    }
                }),
            Filter::select('agama')->label($t('agama'))->options(Penduduk::opsi('agama'))->advanced(),
            Filter::select('pendidikan')->label($t('pendidikan'))->options(Penduduk::opsi('pendidikan'))->advanced(),
            Filter::select('pekerjaan')->label($t('pekerjaan'))->options(Penduduk::opsi('pekerjaan'))->advanced(),
        ];
    }

    /** Age filter groups: key → [min, max] in whole years. */
    private const UMUR = ['balita' => [0, 4], 'anak' => [5, 17], 'dewasa' => [18, 59], 'lansia' => [60, null]];
}

<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Keuangan\Models\Pembayaran;
use Illuminate\Database\Eloquent\Builder;

/**
 * Receipts report (spec 20 §10): accepted payments by date, program, bill
 * type and method, within the user's data scope. The report table and the
 * summary share these filters.
 */
class Penerimaan
{
    /**
     * @param  array<string, string>  $filters  dari, sampai (Y-m-d), prodi, jenis, metode
     * @return Builder<Pembayaran>
     */
    public static function query(array $filters): Builder
    {
        $filters = self::filters($filters);

        return Pembayaran::query()->where('sia_pembayaran.status', Pembayaran::DITERIMA)
            ->whereDate('sia_pembayaran.tanggal', '>=', $filters['dari'])->whereDate('sia_pembayaran.tanggal', '<=', $filters['sampai'])
            ->when(($filters['prodi'] ?? '') !== '', fn (Builder $q) => $q->where('sia_pembayaran.prodi_id', (int) $filters['prodi']))
            ->when(($filters['metode'] ?? '') !== '', fn (Builder $q) => $q->where('sia_pembayaran.metode', $filters['metode']))
            ->when(($filters['jenis'] ?? '') !== '', fn (Builder $q) => $q->whereHas('tagihan', fn (Builder $t) => $t->withoutGlobalScopes()->where('jenis', $filters['jenis'])));
    }

    /**
     * Filters with the default period (this month so far).
     *
     * @param  array<string, string>  $filters
     * @return array<string, string>
     */
    public static function filters(array $filters): array
    {
        $date = fn (?string $v, string $default) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : $default;

        return ['dari' => $date($filters['dari'] ?? null, now()->startOfMonth()->toDateString()),
            'sampai' => $date($filters['sampai'] ?? null, now()->toDateString())] + array_map('strval', $filters);
    }

    /**
     * @param  array<string, string>  $filters
     * @return array{total: float, count: int, prodi: list<array{label: string, count: int, total: float}>, jenis: list<array{label: string, count: int, total: float}>, metode: list<array{label: string, count: int, total: float}>}
     */
    public function ringkasan(array $filters): array
    {
        $t = fn (string $k) => __('siakad::siakad.keuangan.'.$k);
        $group = function (string $column, callable $label) use ($filters): array {
            $q = self::query($filters);
            if ($column === 'jenis') {
                $q->join('sia_tagihan', 'sia_tagihan.id', '=', 'sia_pembayaran.tagihan_id');
                $column = 'sia_tagihan.jenis';
            } else {
                $column = 'sia_pembayaran.'.$column;
            }

            return $q->selectRaw("{$column} as kunci, COUNT(*) as n, SUM(sia_pembayaran.jumlah) as total")->groupBy($column)->orderByDesc('total')
                ->toBase()->get()->map(fn (object $r) => ['label' => $label($r->kunci), 'count' => (int) $r->n, 'total' => round((float) $r->total, 2)])->values()->all();
        };
        $prodi = Prodi::withoutDataScope()->get()->keyBy('id');
        $totals = self::query($filters)->toBase()->selectRaw('COUNT(*) as n, COALESCE(SUM(jumlah), 0) as total')->first();

        return [
            'total' => round((float) ($totals->total ?? 0), 2),
            'count' => (int) ($totals->n ?? 0),
            'prodi' => $group('prodi_id', fn ($id) => $prodi->get((int) $id)?->label() ?? '—'),
            'jenis' => $group('jenis', fn ($j) => $t('jenis_'.$j)),
            'metode' => $group('metode', fn ($m) => $t('method_'.$m)),
        ];
    }
}

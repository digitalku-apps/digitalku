<?php

declare(strict_types=1);

namespace App\Desa\Transparansi\Models;

use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Village budget of one fiscal year; its lines are ApbdesBaris (spec 50 §8).
 *
 * @property int $id
 * @property int $tahun
 * @property string $status
 * @property string|null $nomor_perdes
 * @property Carbon|null $tanggal_penetapan
 * @property string|null $keterangan
 * @property bool $terbit
 * @property-read Collection<int, ApbdesBaris> $baris
 */
class Apbdes extends Model
{
    use Auditable;

    public const STATUS = ['rancangan', 'ditetapkan', 'perubahan'];

    protected $table = 'desa_apbdes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tahun' => 'integer', 'tanggal_penetapan' => 'date', 'terbit' => 'boolean'];
    }

    /** @return HasMany<ApbdesBaris, $this> */
    public function baris(): HasMany
    {
        return $this->hasMany(ApbdesBaris::class)->orderBy('urutan')->orderBy('kode')->orderBy('id');
    }

    /** @param  Builder<self>  $query */
    public function scopeTerbit(Builder $query): void
    {
        $query->where('terbit', true);
    }

    public function statusLabel(): string
    {
        return __('desa::desa.apbdes.status_'.$this->status);
    }

    /**
     * Totals per kind and the derived figures (surplus/deficit, net financing, remaining budget).
     *
     * @return array{pendapatan: array{anggaran: float, realisasi: float}, belanja: array{anggaran: float, realisasi: float}, penerimaan: array{anggaran: float, realisasi: float}, pengeluaran: array{anggaran: float, realisasi: float}, surplus: float, pembiayaan_netto: float, silpa: float, persen_pendapatan: float|null, persen_belanja: float|null}
     */
    public function ringkasan(): array
    {
        $sum = ApbdesBaris::query()->where('apbdes_id', $this->id)->groupBy('jenis')
            ->selectRaw('jenis, SUM(anggaran) as a, SUM(realisasi) as r')->get()
            ->mapWithKeys(fn (ApbdesBaris $b) => [$b->jenis => ['anggaran' => (float) $b->getAttribute('a'), 'realisasi' => (float) $b->getAttribute('r')]]);
        $get = fn (string $jenis) => $sum[$jenis] ?? ['anggaran' => 0.0, 'realisasi' => 0.0];
        [$p, $b, $terima, $keluar] = [$get(ApbdesBaris::PENDAPATAN), $get(ApbdesBaris::BELANJA), $get(ApbdesBaris::PENERIMAAN), $get(ApbdesBaris::PENGELUARAN)];
        $surplus = $p['anggaran'] - $b['anggaran'];
        $netto = $terima['anggaran'] - $keluar['anggaran'];

        return [
            'pendapatan' => $p, 'belanja' => $b, 'penerimaan' => $terima, 'pengeluaran' => $keluar,
            'surplus' => $surplus, 'pembiayaan_netto' => $netto, 'silpa' => $surplus + $netto,
            'persen_pendapatan' => self::persen($p['realisasi'], $p['anggaran']),
            'persen_belanja' => self::persen($b['realisasi'], $b['anggaran']),
        ];
    }

    public static function persen(float $realisasi, float $anggaran): ?float
    {
        return $anggaran > 0 ? round($realisasi / $anggaran * 100, 1) : null;
    }

    /** "78,9%" (or "78.9%" in English); "–" without a budget. */
    public static function persenLabel(?float $persen): string
    {
        if ($persen === null) {
            return '–';
        }
        $en = str_starts_with(app()->getLocale(), 'en');

        return number_format($persen, 1, $en ? '.' : ',', $en ? ',' : '.').'%';
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return self::query()->orderByDesc('tahun')->pluck('tahun', 'id')->map(fn ($t) => (string) $t)->all();
    }
}

<?php

declare(strict_types=1);

namespace App\Desa\Transparansi\Models;

use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * One budget line: kind (income, spending, financing in/out), group/field, description, budget and realisation.
 *
 * @property int $id
 * @property int $apbdes_id
 * @property string $jenis
 * @property string|null $kode
 * @property string $kelompok
 * @property string $uraian
 * @property string $anggaran
 * @property string $realisasi
 * @property int $urutan
 * @property-read Apbdes $apbdes
 */
class ApbdesBaris extends Model
{
    use Auditable;

    public const PENDAPATAN = 'pendapatan';

    public const BELANJA = 'belanja';

    public const PENERIMAAN = 'pembiayaan_penerimaan';

    public const PENGELUARAN = 'pembiayaan_pengeluaran';

    public const JENIS = [self::PENDAPATAN, self::BELANJA, self::PENERIMAAN, self::PENGELUARAN];

    protected $table = 'desa_apbdes_baris';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['anggaran' => 'decimal:2', 'realisasi' => 'decimal:2', 'urutan' => 'integer', 'apbdes_id' => 'integer'];
    }

    /** @return BelongsTo<Apbdes, $this> */
    public function apbdes(): BelongsTo
    {
        return $this->belongsTo(Apbdes::class);
    }

    /** @return array<string, string> */
    public static function jenisOptions(): array
    {
        return collect(self::JENIS)->mapWithKeys(fn ($j) => [$j => __('desa::desa.apbdes.jenis_'.$j)])->all();
    }

    /** Spreadsheet text ("Pendapatan", "Belanja", "Pembiayaan - Penerimaan", "income", …) → kind, or null. */
    public static function jenisDari(mixed $teks): ?string
    {
        $t = Str::slug((string) $teks, '_');
        if (in_array($t, self::JENIS, true)) {
            return $t;
        }
        foreach (self::jenisOptions() as $jenis => $label) {
            if ($t === Str::slug($label, '_')) {
                return $jenis;
            }
        }

        return match (true) {
            str_contains($t, 'penerimaan') => self::PENERIMAAN,
            str_contains($t, 'pengeluaran') => self::PENGELUARAN,
            str_starts_with($t, 'pendapatan'), $t === 'income', $t === 'revenue' => self::PENDAPATAN,
            str_starts_with($t, 'belanja'), $t === 'spending', $t === 'expenditure' => self::BELANJA,
            default => null,
        };
    }

    public static function rupiah(float|string|null $nilai): string
    {
        return 'Rp '.number_format((float) $nilai, 0, ',', '.');
    }
}

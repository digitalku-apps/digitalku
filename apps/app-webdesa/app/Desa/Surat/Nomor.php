<?php

declare(strict_types=1);

namespace App\Desa\Surat;

use App\Desa\Surat\Models\Surat;
use Illuminate\Support\Carbon;

/**
 * Letter numbers from the format in Settings → Desa → Layanan, e.g. "{kode}/{urut}/{bulan_romawi}/{tahun}";
 * the sequence restarts every year, per letter type or across all types.
 */
class Nomor
{
    public const FORMAT = '{kode}/{urut}/{bulan_romawi}/{tahun}';

    private const ROMAWI = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    /**
     * Next number for a letter; call inside the transaction that saves it.
     *
     * @return array{nomor: string, urut: int, tahun: int}
     */
    public function berikut(Surat $surat, Carbon $tanggal): array
    {
        $tahun = (int) $tanggal->format('Y');
        $perJenis = setting('desa.layanan.urut', 'jenis') !== 'global';
        // Lock the highest row instead of using MAX(): PostgreSQL refuses FOR UPDATE with aggregates.
        $urut = (int) Surat::query()->where('tahun', $tahun)->whereNotNull('urut')
            ->when($perJenis, fn ($q) => $q->where('jenis_id', $surat->jenis_id))
            ->orderByDesc('urut')->lockForUpdate()->value('urut') + 1;

        return ['nomor' => $this->format($surat->jenis->kode, $urut, $tanggal), 'urut' => $urut, 'tahun' => $tahun];
    }

    public function format(string $kode, int $urut, Carbon $tanggal): string
    {
        $digit = max(1, min(6, (int) setting('desa.layanan.digit_urut', 3)));
        $ganti = [
            '{kode}' => $kode, '{urut}' => str_pad((string) $urut, $digit, '0', STR_PAD_LEFT),
            '{bulan}' => $tanggal->format('m'), '{bulan_romawi}' => self::ROMAWI[(int) $tanggal->format('n') - 1],
            '{tahun}' => $tanggal->format('Y'), '{kode_desa}' => (string) setting('desa.profil.kode_desa', ''),
        ];

        return mb_substr(strtr((string) (setting('desa.layanan.format_nomor') ?: self::FORMAT), $ganti), 0, 100);
    }
}

<?php

declare(strict_types=1);

namespace App\Siakad\Akademik;

use App\Siakad\Akademik\Models\Prodi;

/**
 * Grade scale (spec 20 §9): letter, minimum final score, weight.
 * Source: the program's own scale (Prodi → Skala nilai), else Settings →
 * Akademik → Nilai, else the default below. KRS (prerequisites, IPS) and
 * grading all read the scale from here.
 *
 * Text format, one letter per line, highest first: "A=85=4.00".
 */
final class Skala
{
    public const DEFAULT = "A=85=4.00\nA-=80=3.70\nB+=75=3.30\nB=70=3.00\nB-=65=2.70\nC+=60=2.30\nC=55=2.00\nD=40=1.00\nE=0=0.00";

    /** @param  list<array{huruf: string, min: float, bobot: float}>  $rows  highest minimum first */
    private function __construct(public readonly array $rows) {}

    public static function untuk(?int $prodiId): self
    {
        $own = $prodiId === null ? null : Prodi::withoutDataScope()->whereKey($prodiId)->value('skala_nilai');

        return self::parse((string) $own)
            ?? self::parse((string) setting('akademik.nilai.skala', ''))
            ?? self::parse(self::DEFAULT)
            ?? new self([]);
    }

    /** Null when the text is not a valid scale. */
    public static function parse(string $text): ?self
    {
        $rows = [];
        foreach (preg_split('/[\r\n]+/', trim($text)) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            if (! preg_match('/^\s*([A-Za-z][A-Za-z0-9+\-]{0,2})\s*=\s*(\d{1,3}(?:[.,]\d{1,2})?)\s*=\s*(\d(?:[.,]\d{1,2})?)\s*$/', $line, $m)) {
                return null;
            }
            $rows[] = ['huruf' => strtoupper($m[1]), 'min' => (float) str_replace(',', '.', $m[2]), 'bobot' => (float) str_replace(',', '.', $m[3])];
        }
        usort($rows, fn ($a, $b) => $b['min'] <=> $a['min']);
        $letters = array_column($rows, 'huruf');
        $valid = $rows !== [] && count($letters) === count(array_unique($letters)) && end($rows)['min'] == 0.0
            && max(array_column($rows, 'min')) <= 100 && max(array_column($rows, 'bobot')) <= 4;

        return $valid ? new self($rows) : null;
    }

    /** @return array{huruf: string, bobot: float} */
    public function nilai(float $angka): array
    {
        foreach ($this->rows as $row) {
            if ($angka + 1e-9 >= $row['min']) {
                return ['huruf' => $row['huruf'], 'bobot' => $row['bobot']];
            }
        }

        return ['huruf' => 'E', 'bobot' => 0.0];
    }

    public function bobot(string $huruf): float
    {
        foreach ($this->rows as $row) {
            if ($row['huruf'] === strtoupper(trim($huruf))) {
                return $row['bobot'];
            }
        }

        return 0.0;
    }

    /** @return list<string> */
    public function huruf(): array
    {
        return array_column($this->rows, 'huruf');
    }
}

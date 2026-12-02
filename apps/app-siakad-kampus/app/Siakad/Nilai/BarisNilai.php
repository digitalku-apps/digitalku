<?php

declare(strict_types=1);

namespace App\Siakad\Nilai;

/** One published grade of a student (a KRS row of a locked class). */
final readonly class BarisNilai
{
    public function __construct(
        public int $detail_id,
        public int $mata_kuliah_id,
        public string $kode,
        public string $nama,
        public int $sks,
        public ?float $nilai_angka,
        public string $nilai_huruf,
        public float $bobot,
        public int $semester_id,
        public string $semester_kode,
        public bool $lulus,
    ) {}

    /** Course name in the current locale (the column holds a JSON translation map). */
    public function namaLokal(): string
    {
        $names = json_decode($this->nama, true);

        return is_array($names) ? (string) ($names[app()->getLocale()] ?? $names['id'] ?? reset($names)) : $this->nama;
    }
}
